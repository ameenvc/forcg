<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorCycleDrafts extends Migration
{
    public function up()
    {
        Schema::create('vendor_cycle_drafts', function (Blueprint $table) {
            $table->unsignedBigInteger('cycle_id');
            $table->string('role', 40);
            $table->unsignedBigInteger('owner_id');
            $table->string('rubric_version', 64);
            $table->text('answers');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['cycle_id', 'role']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_cycle_drafts');
    }
}
