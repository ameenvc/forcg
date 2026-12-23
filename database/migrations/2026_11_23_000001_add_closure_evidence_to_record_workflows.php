<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddClosureEvidenceToRecordWorkflows extends Migration
{
    public function up()
    {
        foreach (['complaint', 'corrective'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->text('closure_evidence')->nullable();
            });
        }
    }

    public function down()
    {
        foreach (['complaint', 'corrective'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('closure_evidence');
            });
        }
    }
}
