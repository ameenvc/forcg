<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMaintainToTargetNatureEnumInObjectivesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("
            ALTER TABLE objectives
            MODIFY target_nature
            ENUM('increase', 'decrease', 'maintain')
            NULL DEFAULT NULL
        ");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("
            ALTER TABLE objectives
            MODIFY target_nature
            ENUM('increase', 'decrease')
            NULL DEFAULT NULL
        ");
    }
}
