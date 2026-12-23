<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PreserveCalibrationDepartmentHistory extends Migration
{
    public function up()
    {
        Schema::create('calibration_department_history', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->primary();
            $table->string('department_name');
            $table->string('department_code')->nullable()->index();
        });
    }

    public function down()
    {
        Schema::dropIfExists('calibration_department_history');
    }
}
