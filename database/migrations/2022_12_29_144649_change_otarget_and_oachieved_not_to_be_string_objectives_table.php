<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeOtargetAndOachievedNotToBeStringObjectivesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('objectives', function (Blueprint $table) {
            // DBAL turned float(8, 4)->change() into plain DOUBLE; Laravel 11+ needs it spelled out.
            $table->double('otarget')->nullable()->change();
            $table->double('oachieved')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('objectives', function (Blueprint $table) {
            $table->string('otarget', 500)->nullable()->change();
            $table->string('oachieved', 500)->nullable()->change();
        });
    }
}
