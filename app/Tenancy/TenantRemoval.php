<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Permanently removes a tenant from the platform after backing up its database.
 *
 * Order matters: validate -> back up (abort on failure) -> drop database -> best-effort DNS and files ->
 * delete central rows -> audit. Every step can be safely repeated if a later step fails.
 */
class TenantRemoval
{
    const SYSTEM_DATABASES = ['information_schema', 'mysql', 'performance_schema', 'sys'];
    const CENTRAL_TABLES = ['saas_operations', 'saas_events', 'saas_dns_records', 'saas_readiness_checks'];

    private function refuse($message, $field = 'delete')
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    public function backupDirectory()
    {
        return rtrim(config('tenancy.backup_path') ?: storage_path('app/tenant-backups'), '/');
    }

    /** Reasons a tenant must never be removed, whatever its state. */
    public function assertRemovable(Tenant $tenant)
    {
        $host = strtolower((string) parse_url($tenant->url(), PHP_URL_HOST));
        if (in_array($tenant->slug, app(TenantManager::class)->reservedSlugs(), true)
            || $host === strtolower((string) config('tenancy.admin_domain'))
            || strtolower($tenant->slug) === 'platform') {
            $this->refuse('The platform workspace cannot be deleted.');
        }
    }

    public function remove(Tenant $tenant, $confirmSlug)
    {
        if (!is_string($confirmSlug) || !hash_equals((string) $tenant->slug, $confirmSlug)) {
            $this->refuse('Type the tenant slug exactly as shown to confirm deletion.', 'confirm_slug');
        }
        $this->assertRemovable($tenant);
        @set_time_limit(900);
        try {
            return app(NodeOperationLock::class)->run(function () use ($tenant) { return $this->removeLocked($tenant->id); });
        } catch (RuntimeException $e) {
            if (strpos($e->getMessage(), 'Another operation processor is active') !== false) {
                $this->refuse('A background tenant action is running on this server. Wait a minute and try again.');
            }
            throw $e;
        }
    }

    private function removeLocked($id)
    {
        $central = DB::connection(config('tenancy.central_connection'));
        $tenant = Tenant::find($id);
        if (!$tenant) { $this->refuse('This tenant has already been deleted.'); }
        $this->assertRemovable($tenant);
        if (!Hosting::isLocal($tenant)) {
            $this->refuse('This tenant is hosted on ' . Hosting::nodeId($tenant) . '. Delete it from the platform console running on that hosting server.');
        }
        // Holding the node lock means nothing is processing; settle stale "running" rows before checking.
        app(TenantOperations::class)->reconcile();
        $tenant = $tenant->fresh();
        $this->assertStatusAllowsDeletion($tenant);
        $operations = $central->table('saas_operations')->where('tenant_id', $tenant->id)->whereIn('status', ['queued', 'running'])->get(['id', 'status']);
        foreach ($operations as $operation) {
            if ($operation->status === 'running') { $this->refuse('An action is running for this tenant. Wait for it to finish, then try again.'); }
        }
        foreach ($operations as $operation) { app(TenantOperations::class)->cancel($tenant, $operation->id); }

        $warnings = [];
        $database = $this->removeDatabase($tenant);
        $dns = ['status' => 'none', 'message' => 'No Cloudflare record was created by this app.'];
        try { $dns = app(CloudflareDns::class)->remove($tenant); }
        catch (\Throwable $e) { $dns = ['status' => 'failed', 'message' => 'DNS cleanup failed unexpectedly.']; Log::warning('Tenant DNS cleanup failed', ['tenant_id' => $tenant->id, 'exception_type' => get_class($e)]); }
        if ($dns['status'] === 'failed') { $warnings[] = 'The Cloudflare DNS record was not removed (' . $dns['message'] . ') Remove it in Cloudflare if it is still there.'; }
        $files = $this->archiveFiles($tenant, $database['stamp']);
        if ($files === false) { $warnings[] = 'The tenant upload folder could not be moved; remove it manually from the server storage.'; }

        $central->transaction(function () use ($central, $tenant) {
            foreach (self::CENTRAL_TABLES as $table) {
                if (Schema::connection(config('tenancy.central_connection'))->hasTable($table)) { $central->table($table)->where('tenant_id', $tenant->id)->delete(); }
            }
            Tenant::where('id', $tenant->id)->delete();
        });
        $summary = ['slug' => $tenant->slug, 'name' => $tenant->name, 'status_before' => $tenant->status, 'database' => $tenant->database_name,
            'backup' => $database['backup'], 'files_backup' => $files ?: null, 'dns' => $dns['status'], 'warnings' => count($warnings)];
        PlatformAccess::audit('tenant_deleted', $tenant->id, $summary);
        Log::notice('Tenant deleted', $summary + ['admin_id' => auth('superadmin')->id()]);
        return ['tenant' => $tenant->slug, 'backup' => $database['backup'], 'files' => $files ?: null, 'dns' => $dns, 'warnings' => $warnings];
    }

    private function assertStatusAllowsDeletion(Tenant $tenant)
    {
        if (in_array($tenant->status, ['failed', 'cancelled'], true) || (!$tenant->provisioned_at && $tenant->status === 'pending')) { return; }
        if ($tenant->status === 'provisioning') { $this->refuse('Setup is still in progress for this tenant. Wait for it to finish or fail, then try again.'); }
        if ($tenant->status !== 'suspended') {
            $this->refuse('Suspend this tenant first (Edit tenant, then Workspace access, then Suspended), then delete it.');
        }
    }

    /** Back up and drop the tenant database. Returns the backup path (or null when no database exists). */
    private function removeDatabase(Tenant $tenant)
    {
        $stamp = date('Ymd-His');
        $name = (string) $tenant->database_name;
        $central = DB::connection(config('tenancy.central_connection'));
        $driver = Hosting::databaseConfig()['driver'];
        if ($driver === 'sqlite') {
            if ($name === '' || $name === ':memory:' || $name === $central->getDatabaseName()) { $this->refuse('This tenant database is protected and cannot be deleted.'); }
            if (!is_file($name)) { return ['backup' => null, 'stamp' => $stamp]; }
            $backup = $this->newBackupPath($tenant, $stamp, 'sqlite.gz');
            $this->gzipFile($name, $backup);
            if (!@unlink($name)) { $this->refuse('The tenant database could not be removed. Nothing else was deleted.'); }
            return ['backup' => $this->relative($backup), 'stamp' => $stamp];
        }
        if ($driver !== 'mysql') { $this->refuse('Deleting tenants requires MySQL.'); }
        $prefix = (string) config('tenancy.database_prefix');
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $name) || in_array(strtolower($name), self::SYSTEM_DATABASES, true)
            || $name === $central->getDatabaseName() || $prefix === '' || strpos($name, $prefix) !== 0) {
            $this->refuse('This tenant database is protected and cannot be deleted.');
        }
        $connection = Hosting::provisioningConfig();
        unset($connection['name']);
        $connection['url'] = null;
        $connection['database'] = null;
        config(['database.connections.tenant_provisioning' => $connection]);
        DB::purge('tenant_provisioning');
        try {
            $server = DB::connection('tenant_provisioning');
            $exists = (int) $server->selectOne('SELECT COUNT(*) AS total FROM information_schema.schemata WHERE schema_name = ?', [$name])->total > 0;
            if (!$exists) { return ['backup' => null, 'stamp' => $stamp]; }
            // Only remove a database this platform created for this tenant (or a legacy provisioned one).
            $marker = null;
            try { $marker = $server->selectOne('SELECT token FROM `' . $name . '`.`_cgbod_setup` WHERE id = ?', [$tenant->id]); }
            catch (\Throwable $e) { $marker = null; }
            $owned = $tenant->provisioning_token && $marker && hash_equals((string) $tenant->provisioning_token, (string) $marker->token);
            if (!$owned && !($tenant->provisioned_at && !$tenant->provisioning_token)) {
                $this->refuse('This database cannot be verified as belonging to this tenant, so it was left untouched. Ask an operator to review it.');
            }
            $backup = $this->newBackupPath($tenant, $stamp, 'sql.gz');
            $this->dumpMysql($connection, $name, $backup);
            $server->statement('DROP DATABASE `' . $name . '`');
            return ['backup' => $this->relative($backup), 'stamp' => $stamp];
        } finally {
            DB::purge('tenant_provisioning');
        }
    }

    private function newBackupPath(Tenant $tenant, $stamp, $extension)
    {
        $dir = $this->backupDirectory();
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) { $this->refuse('The backup folder could not be created, so nothing was deleted.'); }
        return $dir . '/' . $tenant->slug . '-' . $stamp . '.' . $extension;
    }

    private function relative($path)
    {
        $base = rtrim(base_path(), '/') . '/';
        return strpos($path, $base) === 0 ? substr($path, strlen($base)) : $path;
    }

    private function dumpMysql(array $connection, $database, $target)
    {
        $raw = $target . '.partial';
        $arguments = ['mysqldump', '--single-transaction', '--quick', '--routines', '--triggers', '--events',
            '--default-character-set=utf8mb4', '--user=' . ($connection['username'] ?? ''), '--result-file=' . $raw];
        if (!empty($connection['unix_socket'])) { $arguments[] = '--socket=' . $connection['unix_socket']; }
        else { $arguments[] = '--host=' . ($connection['host'] ?? '127.0.0.1'); $arguments[] = '--port=' . ($connection['port'] ?? 3306); }
        $arguments[] = $database;
        try {
            $process = new Process($arguments, null, ['MYSQL_PWD' => (string) ($connection['password'] ?? '')], null, 600);
            $process->run();
            if (!$process->isSuccessful() || !is_file($raw) || filesize($raw) === 0) { throw new RuntimeException('dump failed'); }
            $handle = fopen($raw, 'rb');
            fseek($handle, -512, SEEK_END);
            $tail = (string) fread($handle, 512);
            fclose($handle);
            if (strpos($tail, '-- Dump completed') === false) { throw new RuntimeException('dump incomplete'); }
            $this->gzipFile($raw, $target);
        } catch (\Throwable $e) {
            Log::warning('Tenant backup failed', ['database' => $database, 'exception_type' => get_class($e)]);
            @unlink($target);
            $this->refuse('The database backup failed, so nothing was deleted. Check that mysqldump is available and the backup folder is writable.');
        } finally {
            @unlink($raw);
        }
    }

    private function gzipFile($source, $target)
    {
        $in = fopen($source, 'rb');
        $out = $in ? gzopen($target, 'wb6') : false;
        if (!$in || !$out) { if ($in) { fclose($in); } $this->refuse('The backup file could not be written, so nothing was deleted.'); }
        while (!feof($in)) { gzwrite($out, fread($in, 1048576)); }
        fclose($in);
        gzclose($out);
        @chmod($target, 0640);
        // Prove the archive reads back completely before anything is destroyed.
        $check = gzopen($target, 'rb');
        $bytes = 0;
        while ($check && !gzeof($check)) { $bytes += strlen((string) gzread($check, 1048576)); }
        if ($check) { gzclose($check); }
        if ($bytes !== filesize($source)) { @unlink($target); $this->refuse('The backup could not be verified, so nothing was deleted.'); }
    }

    /** Move (never delete) the tenant's uploaded files next to the database backup. */
    private function archiveFiles(Tenant $tenant, $stamp)
    {
        $root = rtrim((string) config('tenancy.storage_root'), '/') . '/' . $tenant->slug;
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $tenant->slug) || !is_dir($root)) { return null; }
        try {
            $dir = $this->backupDirectory();
            if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
            $destination = $dir . '/' . $tenant->slug . '-' . $stamp . '-files';
            return File::moveDirectory($root, $destination) ? $this->relative($destination) : false;
        } catch (\Throwable $e) {
            Log::warning('Tenant files could not be archived', ['tenant_id' => $tenant->id, 'exception_type' => get_class($e)]);
            return false;
        }
    }
}
