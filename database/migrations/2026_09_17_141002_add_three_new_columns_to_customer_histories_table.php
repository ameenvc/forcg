<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddThreeNewColumnsToCustomerHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('customer_histories', function (Blueprint $table) {
            $table->bigInteger('survey_register_id')->nullable()->default(0);
            $table->longText('survey_data')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('customer_histories', function (Blueprint $table) {
            $table->dropColumn('survey_register_id');
            $table->dropColumn('survey_data');
        });
    }
}
