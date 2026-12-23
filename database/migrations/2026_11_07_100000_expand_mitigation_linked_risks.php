<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExpandMitigationLinkedRisks extends Migration
{
    public function up()
    {
        if (Schema::hasTable('mitigations') && Schema::hasColumn('mitigations', 'link_other_risk')) {
            Schema::table('mitigations', function (Blueprint $table) {
                $table->text('link_other_risk')->nullable()->change();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('mitigations') && Schema::hasColumn('mitigations', 'link_other_risk')) {
            // Refuse to truncate linked-risk IDs or names during rollback.
            if (DB::table('mitigations')->whereRaw('LENGTH(link_other_risk) > 255')->exists()) {
                throw new RuntimeException('Linked-risk data exceeds 255 bytes; retain the expanded column to preserve records.');
            }
            Schema::table('mitigations', function (Blueprint $table) {
                $table->string('link_other_risk')->nullable()->change();
            });
        }
    }
}
