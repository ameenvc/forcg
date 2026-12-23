<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EnableStandaloneChangeLogRegister extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('modenadisable', 'change_log')) {
            Schema::table('modenadisable', function (Blueprint $table) {
                $table->boolean('change_log')->default(false);
            });
            DB::table('modenadisable')->where('contextmanagement', 1)->update(['change_log' => true]);
        }

        DB::table('user_gates')->where('key', 'context-all-pages')->select('id', 'users_id', 'saver_users_id')
            ->chunkById(500, function ($grants) {
                foreach ($grants as $grant) {
                    $permission = ['users_id' => $grant->users_id, 'key' => 'change-log-all-pages'];
                    if (!DB::table('user_gates')->where($permission)->exists()) {
                        DB::table('user_gates')->insert($permission + [
                            'saver_users_id' => $grant->saver_users_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        DB::table('user_gates')->where('key', 'change-log-all-pages')->delete();
        Schema::table('modenadisable', function (Blueprint $table) {
            $table->dropColumn('change_log');
        });
    }
}
