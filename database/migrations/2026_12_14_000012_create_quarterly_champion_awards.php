<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuarterlyChampionAwards extends Migration
{
    public function up()
    {
        Schema::create('quarterly_champion_awards', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index();
            $table->string('category', 20);
            $table->string('period', 7);
            $table->unsignedInteger('points');
            $table->text('evidence');
            $table->text('citation');
            $table->string('nominated_by', 50);
            $table->string('confirmed_by', 50)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('winner_key', 32)->nullable()->unique();
            $table->timestamps();
            $table->unique(['user_id', 'category', 'period'], 'quarterly_champion_nominee_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('quarterly_champion_awards');
    }
}
