<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomerSurveyRegistersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customer_survey_registers', function (Blueprint $table) {
            $table->id();
            $table->string('survey_register_uid');
            $table->bigInteger('user_id');
            $table->bigInteger('customer_id');
            $table->string('survey_type');
            $table->longText('customer_emails')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_survey_registers');
    }
}
