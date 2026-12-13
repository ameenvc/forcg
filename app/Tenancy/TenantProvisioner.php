<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class TenantProvisioner
{
    public function provision(Tenant $tenant, $passwordHash, $schema = null)
    {
        return app(NodeOperationLock::class)->run(function () use ($tenant, $passwordHash, $schema) {
            return $this->run($tenant, $passwordHash, $schema);
        });
    }

    private function checkpoint(Tenant $tenant, $step)
    {
        app(NodeOperationLock::class)->assertHeld();
        $tenant->update(['provisioning_step' => $step]);
        DB::connection(config('tenancy.central_connection'))->table('saas_operations')
            ->where('tenant_id', $tenant->id)->where('type', 'provision')->where('status', 'running')
            ->where('hosting_node', Hosting::nodeId($tenant))->update(['step' => $step, 'heartbeat_at' => now(), 'updated_at' => now()]);
    }

    private function run(Tenant $tenant, $passwordHash, $schema)
    {
        Hosting::assertLocal($tenant);
        if (!in_array($tenant->status, ['pending', 'failed'], true) || $tenant->provisioned_at) { throw new RuntimeException('Workspace is not eligible for setup.'); }
        if (!$passwordHash || ($schema && !is_file($schema))) { throw new RuntimeException('Setup credentials or baseline are unavailable.'); }
        if ($schema && $tenant->provisioning_step) { throw new RuntimeException('Baseline recovery requires operator review.'); }
        $context = app(TenantContext::class);
        $manager = app(TenantManager::class);
        $claimed = Tenant::where('id', $tenant->id)->whereIn('status', ['pending', 'failed'])->whereNull('provisioned_at')->update(['status' => 'provisioning']);
        if (!$claimed) { throw new RuntimeException('Another process claimed this tenant.'); }
        $tenant = $tenant->fresh();
        try {
            if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $tenant->database_name)) { throw new RuntimeException('Invalid database name.'); }
            $step = $tenant->provisioning_step;
            if ($step && ($tenant->provisioning_database !== $tenant->database_name || $tenant->provisioning_node !== Hosting::nodeId($tenant))) {
                throw new RuntimeException('Recorded setup ownership does not match the database/node.');
            }
            // Ambiguous DDL cannot be safely replayed; preserve its database for investigation.
            if ($step && !in_array($step, ['database_created', 'schema_ready', 'owner_initializing', 'owner_ready'], true)) {
                throw new RuntimeException('Setup stopped inside an unsafe stage; operator review is required.');
            }
            $connection = Hosting::provisioningConfig();
            if ($connection['driver'] !== 'mysql') { throw new RuntimeException('Provisioning requires MySQL.'); }
            unset($connection['name']);
            $connection['url'] = null;
            $connection['database'] = null;
            config(['database.connections.tenant_provisioning' => $connection]);
            DB::purge('tenant_provisioning');
            $server = DB::connection('tenant_provisioning');
            $exists = (int) $server->selectOne('SELECT COUNT(*) AS total FROM information_schema.schemata WHERE schema_name = ?', [$tenant->database_name])->total > 0;
            if (!$step) {
                if ($exists) { throw new RuntimeException('An existing database must never be adopted by a setup retry.'); }
                $tenant->update(['provisioning_database' => $tenant->database_name, 'provisioning_node' => Hosting::nodeId($tenant), 'provisioning_token' => bin2hex(random_bytes(32))]);
                $this->checkpoint($tenant, 'database_creating');
                $server->statement('CREATE DATABASE `' . $tenant->database_name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $server->statement('CREATE TABLE `' . $tenant->database_name . '`.`_cgbod_setup` (id INT PRIMARY KEY, token CHAR(64) NOT NULL) ENGINE=InnoDB');
                $server->insert('INSERT INTO `' . $tenant->database_name . '`.`_cgbod_setup` (id, token) VALUES (?, ?)', [$tenant->id, $tenant->provisioning_token]);
                $this->checkpoint($tenant, 'database_created');
                $step = 'database_created';
            } elseif (!$exists) { throw new RuntimeException('Recorded setup database is missing.'); }
            $marker = $server->selectOne('SELECT token FROM `' . $tenant->database_name . '`.`_cgbod_setup` WHERE id = ?', [$tenant->id]);
            if (!$tenant->provisioning_token || !$marker || !hash_equals($tenant->provisioning_token, $marker->token)) { throw new RuntimeException('Database setup ownership marker does not match.'); }
            $context->activate($tenant, true, $connection);
            if ($step === 'database_created') {
                $tables = $server->selectOne('SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = ? AND table_name <> ?', [$tenant->database_name, '_cgbod_setup']);
                if ((int) $tables->total !== 0) { throw new RuntimeException('Database is not empty at the database-created checkpoint.'); }
                $this->checkpoint($tenant, 'schema_initializing');
                if ($schema) {
                    $sql = file_get_contents($schema);
                    if (preg_match('/\b(USE|CREATE\s+DATABASE|DROP\s+DATABASE)\b/i', $sql)) { throw new RuntimeException('Baseline must not select or create/drop databases.'); }
                    DB::connection('tenant')->getPdo()->exec($sql);
                } elseif (\Illuminate\Support\Facades\Artisan::call('migrate', ['--database' => 'tenant', '--force' => true]) !== 0 ||
                    \Illuminate\Support\Facades\Artisan::call('db:seed', ['--database' => 'tenant', '--force' => true]) !== 0) {
                    throw new RuntimeException('Schema initialization failed; operator review is required.');
                }
                $this->checkpoint($tenant, 'schema_ready');
                $step = 'schema_ready';
            }
            if ($step === 'schema_ready') {
                foreach (['users', 'admins'] as $table) {
                    if (DB::connection('tenant')->table($table)->exists()) { throw new RuntimeException('A fresh baseline must not contain user/admin accounts.'); }
                }
            }
            if ($step !== 'owner_ready') { $this->checkpoint($tenant, 'owner_initializing'); }
            $this->initializeOwner($tenant, $passwordHash, $step === 'owner_ready', in_array($step, ['owner_initializing', 'owner_ready'], true));
            $this->checkpoint($tenant, 'owner_ready');
            $context->end();
            DB::connection(config('tenancy.central_connection'))->transaction(function () use ($tenant, $manager) {
                $tenant->update(['status' => 'active', 'provisioned_at' => now(), 'provisioning_step' => 'complete']);
                $manager->audit($tenant, 'provisioned');
            });
        } catch (\Throwable $e) {
            $context->end();
            app(NodeOperationLock::class)->assertHeld();
            $tenant->update(['status' => 'failed']);
            $manager->audit($tenant, 'provisioning_failed');
            throw $e;
        } finally {
            $context->end();
            DB::purge('tenant_provisioning');
        }
    }

    private function initializeOwner(Tenant $tenant, $passwordHash, $mustExist, $allowExisting)
    {
        // Require transactional tables before owner writes or seed credential cleanup.
        foreach (['users', 'admins', 'super_admins', 'companysize'] as $table) {
            $row = DB::connection('tenant')->selectOne('SELECT ENGINE AS engine FROM information_schema.tables WHERE table_schema = ? AND table_name = ?', [$tenant->database_name, $table]);
            if (!$row || strtoupper($row->engine) !== 'INNODB') { throw new RuntimeException('Owner initialization requires validated transactional tables.'); }
        }
        DB::connection('tenant')->transaction(function () use ($tenant, $passwordHash, $mustExist, $allowExisting) {
            if (DB::connection('tenant')->table('companysize')->where('id', 1)->count() !== 1) { throw new RuntimeException('Company baseline requires review.'); }
            foreach (['users', 'admins'] as $table) {
                $columns = Schema::getColumnListing($table);
                // Only the users table carries an "approved" flag; the admins table has never had one.
                $required = $table === 'users' ? ['id', 'email', 'password', 'employeeid', 'type', 'approved'] : ['id', 'email', 'password', 'employeeid', 'type'];
                if (array_diff($required, $columns)) { throw new RuntimeException('Owner schema requires review.'); }
                $rows = DB::connection('tenant')->table($table)->lockForUpdate()->get();
                if ((!$allowExisting && count($rows)) || count($rows) > 1 || ($mustExist && count($rows) !== 1)) { throw new RuntimeException('Unexpected existing accounts; operator review is required.'); }
                if (count($rows) === 1) {
                    $owner = $rows->first();
                    if ($owner->email !== $tenant->owner_email || $owner->employeeid !== 'OWNER' || (int) $owner->type !== 1 || (in_array('approved', $columns, true) && (int) $owner->approved !== 1)) {
                        throw new RuntimeException('Existing owner does not match setup.');
                    }
                    DB::connection('tenant')->table($table)->where('id', $owner->id)->update(['password' => $passwordHash, 'remember_token' => Str::random(60), 'updated_at' => now()]);
                } else {
                    $values = ['name' => $tenant->name . ' administrator', 'email' => $tenant->owner_email,
                        'password' => $passwordHash, 'type' => 1, 'approved' => 1, 'employeeid' => 'OWNER', 'logdevices' => 0,
                        'is_email_verified' => 1, 'email_verified_at' => now(), 'created_at' => now(), 'updated_at' => now()];
                    $row = array_intersect_key($values, array_flip($columns));
                    if ($table === 'admins') { $row['appname'] = $tenant->slug; $row['appname_to_display'] = $tenant->name; }
                    DB::connection('tenant')->table($table)->insert($row);
                }
            }
            DB::connection('tenant')->table('super_admins')->delete();
            DB::connection('tenant')->table('companysize')->where('id', 1)->update(['name' => $tenant->name, 'email' => $tenant->owner_email, 'loginsperperson' => 5]);
        });
    }
}
