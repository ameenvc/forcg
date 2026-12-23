<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ExtendStrategicObjectives extends Migration
{
    public function up()
    {
        Schema::table('strategic_objectives', function (Blueprint $table) {
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->date('planning_start')->nullable();
            $table->date('planning_end')->nullable();
        });
    }

    public function down()
    {
        Schema::table('strategic_objectives', function (Blueprint $table) {
            $table->dropColumn(['owner_user_id','planning_start','planning_end']);
        });
    }
}
