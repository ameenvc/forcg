<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateEmergencyResponseTrialTables extends Migration
{
    public function up()
    {
        Schema::create('emergency_response_trial_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('mode', 10)->default('off');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamp('requested_at')->nullable();
        });
        DB::table('emergency_response_trial_settings')->insert(['id'=>1, 'mode'=>'off']);

        Schema::create('emergency_response_trial_records', function (Blueprint $table) {
            // Keep this ledger even if a record is later removed after upgrading.
            $table->unsignedBigInteger('record_id')->primary();
        });
    }

    public function down()
    {
        Schema::dropIfExists('emergency_response_trial_records');
        Schema::dropIfExists('emergency_response_trial_settings');
    }
}
