<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeDatatypeInMitigationHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mitigation_histories', function (Blueprint $table) {
            $table->decimal('existing_likelihood',2,1)->unsigned()->nullable()->change();
            $table->decimal('existing_impact',2,1)->unsigned()->nullable()->change();
            $table->decimal('new_likelihood',2,1)->unsigned()->nullable()->change();
            $table->decimal('new_impact',2,1)->unsigned()->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mitigation_histories', function (Blueprint $table) {
            $table->unsignedInteger('existing_likelihood')->nullable()->change();
            $table->unsignedInteger('existing_impact')->nullable()->change();
            $table->unsignedInteger('new_likelihood')->nullable()->change();
            $table->unsignedInteger('new_impact')->nullable()->change();
        });
    }
}
