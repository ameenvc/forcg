<?php

namespace Tests\Integration;

use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantOperations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Opt-in: disposable MySQL/MariaDB server; never target an application database. */
class TenantRecoveryTest extends TestCase
{
    private $registry;
    private $databases = [];
    private $variables;

    public function createApplication()
    {
        if (!getenv('RECOVERY_MYSQL_HOST')) { $this->markTestSkipped('Set RECOVERY_MYSQL_HOST for an isolated integration server.'); }
        $this->variables = [
            'TENANCY_ENABLED' => 'true', 'TENANCY_SOURCE_CONNECTION' => 'mysql', 'TENANCY_NODE_ID' => 'local',
            'TENANCY_BASE_DOMAIN' => 'cgbod.test', 'TENANCY_HOST_PREFIX' => '',
            'DB_HOST' => getenv('RECOVERY_MYSQL_HOST'), 'DB_PORT' => '3306', 'DB_DATABASE' => 'recovery_registry',
            'DB_USERNAME' => 'root', 'DB_PASSWORD' => 'recovery-test-only', 'APP_ENV' => 'testing',
            'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
        ];
        foreach ($this->variables as $key => $value) { $_ENV[$key] = $_SERVER[$key] = $value; }
        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['tenancy.readiness.automatic' => false]);
        $this->registry = 'recovery_registry_' . bin2hex(random_bytes(6));
        DB::connection('saas_central')->statement('CREATE DATABASE `' . $this->registry . '`');
        config(['database.connections.saas_central.database' => $this->registry]); DB::purge('saas_central');
        app(TenantContext::class)->central();
        foreach (glob(database_path('migrations/central/*.php')) as $file) {
            require_once $file;
            // Migration class names are deterministic StudlyCase suffixes.
            $name = preg_replace('/^\d+_\d+_\d+_\d+_/', '', basename($file, '.php'));
            $class = str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
            (new $class)->up();
        }
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->end();
        foreach (array_merge($this->databases, [$this->registry]) as $database) {
            if (preg_match('/^recovery_(?:tenant|registry)_[a-f0-9]+$/D', $database)) { DB::connection('saas_central')->statement('DROP DATABASE IF EXISTS `' . $database . '`'); }
        }
        parent::tearDown();
        foreach (array_keys($this->variables ?? []) as $key) { unset($_ENV[$key], $_SERVER[$key]); }
    }

    private function tenant($step = null)
    {
        $tenant = app(TenantManager::class)->register(['name' => 'Recovery', 'slug' => 'recovery', 'owner_email' => 'owner@example.test', 'plan' => 'starter']);
        $name = 'recovery_tenant_' . bin2hex(random_bytes(6)); $this->databases[] = $name;
        $tenant->update(['database_name' => $name]);
        if ($step) {
            DB::connection('saas_central')->statement('CREATE DATABASE `' . $name . '`');
            $token = bin2hex(random_bytes(32));
            $tenant->update(['status' => 'failed', 'provisioning_step' => $step, 'provisioning_database' => $name, 'provisioning_node' => 'local', 'provisioning_token' => $token]);
            DB::connection('saas_central')->statement('CREATE TABLE `' . $name . '`.`_cgbod_setup` (id INT PRIMARY KEY, token CHAR(64) NOT NULL) ENGINE=InnoDB');
            DB::connection('saas_central')->insert('INSERT INTO `' . $name . '`.`_cgbod_setup` (id, token) VALUES (?, ?)', [$tenant->id, $token]);
        }
        return $tenant->fresh();
    }

    private function minimalSchema($database)
    {
        $server = DB::connection('saas_central');
        foreach (['users', 'admins'] as $table) {
            $server->statement('CREATE TABLE `' . $database . '`.`' . $table . '` (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150), email VARCHAR(190), password VARCHAR(255), employeeid VARCHAR(50), type INT, approved INT, remember_token VARCHAR(100), appname VARCHAR(100), appname_to_display VARCHAR(150), created_at DATETIME, updated_at DATETIME) ENGINE=InnoDB');
        }
        $server->statement('CREATE TABLE `' . $database . '`.super_admins (id INT PRIMARY KEY) ENGINE=InnoDB');
        $server->statement('CREATE TABLE `' . $database . '`.companysize (id INT PRIMARY KEY, name VARCHAR(150), email VARCHAR(190), loginsperperson INT) ENGINE=InnoDB');
        $server->statement('INSERT INTO `' . $database . '`.companysize (id) VALUES (1)');
    }

    public function test_sigkill_after_database_creation_reconciles_and_resumes_without_recreating_database()
    {
        $tenant = $this->tenant(); $service = app(TenantOperations::class);
        $id = $service->enqueue($tenant, 'provision', 'original-owner-password');
        $env = array_merge($this->variables, ['DB_DATABASE' => $this->registry]);
        $process = new Process([PHP_BINARY, base_path('tests/Fixtures/interrupted-provision.php')], base_path(), $env);
        $process->setTimeout(20); $process->start();
        try {
            $ready = $process->waitUntil(function ($type, $buffer) { return strpos($buffer, 'CHECKPOINT_READY') !== false; });
            $this->assertTrue($ready, $process->getErrorOutput());
            $blocked = false;
            try { $service->reconcile(); } catch (\RuntimeException $e) { $blocked = true; }
            $this->assertTrue($blocked, 'A live processor must block reconciliation.');
            $this->assertDatabaseHas('saas_operations', ['id' => $id, 'status' => 'running'], 'saas_central');
            $process->signal(9); $process->wait();
        } finally { if ($process->isRunning()) { $process->stop(0, 9); } }
        $this->assertSame('database_created', $tenant->fresh()->provisioning_step);
        // The DB server may need a moment to observe the killed TCP session closing.
        $deadline = microtime(true) + 5;
        do {
            try { $reconciled = $service->reconcile(); break; }
            catch (\RuntimeException $e) {
                if (strpos($e->getMessage(), 'Another operation processor') === false || microtime(true) >= $deadline) { throw $e; }
                usleep(50000);
            }
        } while (true);
        $this->assertSame(1, $reconciled);
        $this->assertDatabaseHas('saas_operations', ['id' => $id, 'status' => 'interrupted', 'password_hash' => null], 'saas_central');
        // Synthetic schema exercises recovery, not legacy migration compatibility.
        Artisan::shouldReceive('call')->once()->with('migrate', ['--database' => 'tenant', '--force' => true])->andReturnUsing(function () use ($tenant) { $this->minimalSchema($tenant->database_name); return 0; });
        Artisan::shouldReceive('call')->once()->with('db:seed', ['--database' => 'tenant', '--force' => true])->andReturn(0);
        $service->enqueue($tenant->fresh(), 'provision', 'replacement-owner-password');
        $service->process();
        $this->assertSame('active', $tenant->fresh()->status);
        $this->assertSame('complete', $tenant->fresh()->provisioning_step);
        app(TenantContext::class)->activate($tenant->fresh());
        $this->assertSame(1, DB::table('users')->count()); $this->assertSame(1, DB::table('admins')->count());
        $this->assertTrue(Hash::check('replacement-owner-password', DB::table('users')->value('password')));
    }

    public function test_partial_schema_is_preserved_and_never_replayed()
    {
        $tenant = $this->tenant('schema_initializing');
        DB::connection('saas_central')->statement('CREATE TABLE `' . $tenant->database_name . '`.sentinel (id INT)');
        app(TenantOperations::class)->enqueue($tenant, 'provision', 'replacement-owner-password');
        app(TenantOperations::class)->process();
        $this->assertSame('failed', $tenant->fresh()->status);
        $this->assertSame(1, (int) DB::connection('saas_central')->selectOne('SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = ? AND table_name = ?', [$tenant->database_name, 'sentinel'])->total);
        $this->assertDatabaseHas('saas_operations', ['status' => 'failed', 'password_hash' => null], 'saas_central');
    }

    public function test_completed_schema_resumes_owner_creation_without_migrations()
    {
        $tenant = $this->tenant('schema_ready'); $this->minimalSchema($tenant->database_name);
        app(TenantOperations::class)->enqueue($tenant, 'provision', 'replacement-owner-password');
        app(TenantOperations::class)->process();
        $this->assertSame('active', $tenant->fresh()->status);
        app(TenantContext::class)->activate($tenant->fresh());
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_database_without_setup_ownership_is_not_adopted()
    {
        $tenant = $this->tenant();
        DB::connection('saas_central')->statement('CREATE DATABASE `' . $tenant->database_name . '`');
        $this->minimalSchema($tenant->database_name);
        app(TenantOperations::class)->enqueue($tenant, 'provision', 'replacement-owner-password');
        app(TenantOperations::class)->process();
        $this->assertSame('failed', $tenant->fresh()->status);
        $this->assertNull($tenant->fresh()->provisioning_step);
        $this->assertSame(4, (int) DB::connection('saas_central')->selectOne('SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = ?', [$tenant->database_name])->total);
    }
    public function test_owner_transaction_can_resume_without_duplicate_accounts()
    {
        $tenant = $this->tenant('owner_initializing'); $this->minimalSchema($tenant->database_name);
        DB::connection('saas_central')->insert('INSERT INTO `' . $tenant->database_name . '`.users (email, employeeid, type, approved, password) VALUES (?, ?, ?, ?, ?)', [$tenant->owner_email, 'OWNER', 1, 1, 'old-hash']);
        app(TenantOperations::class)->enqueue($tenant, 'provision', 'replacement-owner-password');
        app(TenantOperations::class)->process();
        $this->assertSame('active', $tenant->fresh()->status);
        app(TenantContext::class)->activate($tenant->fresh());
        foreach (['users', 'admins'] as $table) {
            $this->assertSame(1, DB::table($table)->count());
            $this->assertTrue(Hash::check('replacement-owner-password', DB::table($table)->value('password')));
        }
    }

    public function test_unexpected_account_is_not_overwritten_by_recovery()
    {
        $tenant = $this->tenant('owner_initializing'); $this->minimalSchema($tenant->database_name);
        DB::connection('saas_central')->insert('INSERT INTO `' . $tenant->database_name . '`.users (email, employeeid, type, approved, password) VALUES (?, ?, ?, ?, ?)', ['different@example.test', 'OWNER', 1, 1, 'keep-this-hash']);
        app(TenantOperations::class)->enqueue($tenant, 'provision', 'replacement-owner-password');
        app(TenantOperations::class)->process();
        $this->assertSame('failed', $tenant->fresh()->status);
        $row = DB::connection('saas_central')->selectOne('SELECT password FROM `' . $tenant->database_name . '`.users');
        $this->assertSame('keep-this-hash', $row->password);
        $this->assertSame(0, (int) DB::connection('saas_central')->selectOne('SELECT COUNT(*) AS total FROM `' . $tenant->database_name . '`.admins')->total);
    }

    public function test_database_created_checkpoint_with_unexpected_tables_is_not_resumed()
    {
        $tenant = $this->tenant('database_created'); $this->minimalSchema($tenant->database_name);
        app(TenantOperations::class)->enqueue($tenant, 'provision', 'replacement-owner-password');
        app(TenantOperations::class)->process();
        $this->assertSame('failed', $tenant->fresh()->status);
        $this->assertSame('database_created', $tenant->fresh()->provisioning_step);
    }

    public function test_mismatched_database_marker_blocks_recovery_before_owner_writes()
    {
        $tenant = $this->tenant('schema_ready'); $this->minimalSchema($tenant->database_name);
        DB::connection('saas_central')->statement('UPDATE `' . $tenant->database_name . '`.`_cgbod_setup` SET token = ?', [str_repeat('0', 64)]);
        app(TenantOperations::class)->enqueue($tenant, 'provision', 'replacement-owner-password');
        app(TenantOperations::class)->process();
        $this->assertSame('failed', $tenant->fresh()->status);
        $this->assertSame(0, (int) DB::connection('saas_central')->selectOne('SELECT COUNT(*) AS total FROM `' . $tenant->database_name . '`.users')->total);
    }

}
