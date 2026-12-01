<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Serialize setup/recovery on a node. Connection/process death releases the lock. */
class NodeOperationLock
{
    private $depth = 0;
    private $connection;
    private $key;

    public function assertHeld()
    {
        if (!$this->depth) { throw new RuntimeException('Operation lock is not held.'); }
        if ($this->connection && $this->connection->getDriverName() === 'mysql') {
            $row = $this->connection->selectOne('SELECT IS_USED_LOCK(?) = CONNECTION_ID() AS owned', [$this->key]);
            if ((int) $row->owned !== 1) { throw new RuntimeException('Operation lock ownership was lost.'); }
        }
    }

    public function run(callable $callback)
    {
        if ($this->depth) { $this->assertHeld(); return $callback(); }
        $connection = DB::connection(config('tenancy.central_connection'));
        $key = 'cgbod_ops_' . substr(hash('sha256', $connection->getDatabaseName() . ':' . config('tenancy.node_id')), 0, 48);
        $file = null;
        if ($connection->getDriverName() === 'mysql') {
            if ((int) $connection->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$key])->acquired !== 1) {
                throw new RuntimeException('Another operation processor is active on this node.');
            }
        } elseif ($connection->getDriverName() === 'sqlite') {
            // SQLite fixtures/local nodes share a host; production MySQL uses its server lock.
            $file = fopen(sys_get_temp_dir() . '/' . $key . '.lock', 'c');
            if (!$file || !flock($file, LOCK_EX | LOCK_NB)) {
                if ($file) { fclose($file); }
                throw new RuntimeException('Another operation processor is active on this node.');
            }
        } else { throw new RuntimeException('Operation locking requires MySQL or SQLite.'); }
        $this->connection = $connection;
        $this->key = $key;
        $this->depth++;
        try { return $callback(); }
        finally {
            $this->depth--;
            if ($file) { flock($file, LOCK_UN); fclose($file); }
            else { $connection->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key]); }
        }
    }
}
