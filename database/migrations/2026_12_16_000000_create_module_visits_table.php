<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// One row per module visit (opening a module page), used for aggregate usage counts only.
class CreateModuleVisitsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('module_visits')) {
            Schema::create('module_visits', function (Blueprint $table) {
                $table->id();
                $table->string('module_name', 64);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->date('visited_on');
                $table->dateTime('visited_at');
                $table->index(['visited_on', 'module_name']);
                $table->index(['user_id', 'module_name', 'visited_at']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('module_visits');
    }
}
