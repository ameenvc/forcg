<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeEvaluatorColumnsInVendorTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->string('end_user_id', 255)->nullable()->change();
            $table->string('system_compliance_user_id', 255)->nullable()->change();
            $table->string('supply_chain_representative_user_id', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->unsignedBigInteger('end_user_id')->nullable()->change();
            $table->unsignedBigInteger('system_compliance_user_id')->nullable()->change();
            $table->unsignedBigInteger('supply_chain_representative_user_id')->nullable()->change();
        });
    }
}

