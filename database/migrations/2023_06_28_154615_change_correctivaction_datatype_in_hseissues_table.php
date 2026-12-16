<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeCorrectivactionDatatypeInHseissuesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hseissues', function (Blueprint $table) {
            $table->text('rootcause')->nullable()->change();
			$table->text('correctiveaction')->nullable()->change();
			$table->text('correction')->nullable()->change();
			
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hseissues', function (Blueprint $table) {
            $table->string('rootcause',255)->change();
			$table->string('correctiveaction',255)->change();
			$table->string('correction',255)->change();
        });
    }
}
