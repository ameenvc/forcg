<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AllowEmployeeCodesInTrainingEvaluations extends Migration
{
    public function up()
    {
        Schema::table('hr_training', function (Blueprint $table) {
            $table->string('evaluatedby')->nullable()->change();
        });
    }

    public function down()
    {
        // Keep stored evaluator codes intact when rolling back the application.
    }
}
