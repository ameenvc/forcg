<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddImagePathToCalibrationInstruments extends Migration
{
    public function up()
    {
        Schema::table('calibration_instruments', function (Blueprint $table) {
            $table->string('instrument_image_path')->nullable();
        });
    }

    public function down()
    {
        Schema::table('calibration_instruments', function (Blueprint $table) {
            $table->dropColumn('instrument_image_path');
        });
    }
}
