<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStrategicObjectives extends Migration
{
    public function up()
    {
        Schema::create('strategic_objectives', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title', 200);
            $table->string('owner', 150);
            $table->unsignedSmallInteger('planning_year');
            $table->text('assessment')->nullable();
            $table->timestamps();
        });
        Schema::table('objectives', function (Blueprint $table) {
            $table->unsignedBigInteger('strategic_objective_id')->nullable()->index();
            $table->foreign('strategic_objective_id')->references('id')->on('strategic_objectives');
        });
    }

    public function down()
    {
        Schema::table('objectives', function (Blueprint $table) {
            $table->dropForeign(['strategic_objective_id']);
            $table->dropColumn('strategic_objective_id');
        });
        Schema::dropIfExists('strategic_objectives');
    }
}
