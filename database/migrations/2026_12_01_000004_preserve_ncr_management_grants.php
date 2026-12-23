<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PreserveNcrManagementGrants extends Migration
{
    private const GRANTS = ['corrective-add-attachment', 'corrective-change-investigation-team'];

    public function up()
    {
        if (!Schema::hasTable('issuereviewers') || !Schema::hasTable('users') || !Schema::hasTable('user_gates')) {
            return;
        }

        DB::table('users')->whereNull('deleted_at')
            ->whereIn('email', DB::table('issuereviewers')->select('email'))
            ->chunkById(200, function ($users) {
                $existing = DB::table('user_gates')->whereIn('users_id', $users->pluck('id'))
                    ->whereIn('key', self::GRANTS)->get()->groupBy('users_id');
                $grants = [];
                $now = now();
                foreach ($users as $user) {
                    $assigned = $existing->get($user->id, collect())->pluck('key')->all();
                    foreach (array_diff(self::GRANTS, $assigned) as $grant) {
                        $grants[] = ['users_id' => $user->id, 'saver_users_id' => 0, 'key' => $grant, 'created_at' => $now, 'updated_at' => $now];
                    }
                }
                if ($grants) DB::table('user_gates')->insert($grants);
            }, 'id');
    }

    public function down()
    {
        if (Schema::hasTable('user_gates')) {
            DB::table('user_gates')->whereIn('key', self::GRANTS)->delete();
        }
    }
}
