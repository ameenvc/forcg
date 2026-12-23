<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMishalWeeklyBriefings extends Migration
{
    public function up()
    {
        Schema::create('mishal_weekly_briefings', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->unsignedTinyInteger('weekday');
            $table->date('last_run')->nullable();
            $table->unsignedInteger('match_count')->nullable();
            $table->text('record_keys')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('mishal_weekly_briefings');
    }
}
