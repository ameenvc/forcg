<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorCycleEvidence extends Migration
{
    public function up()
    {
        Schema::create('vendor_cycle_evidence', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('submission_id')->index();
            $table->string('path');
            $table->string('original_name');
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_cycle_evidence');
    }
}
