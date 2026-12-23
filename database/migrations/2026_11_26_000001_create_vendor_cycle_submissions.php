<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorCycleSubmissions extends Migration
{
    public function up()
    {
        Schema::create('vendor_cycle_submissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('cycle_id');
            $table->string('role', 40);
            $table->unsignedBigInteger('submitted_by');
            $table->string('rubric_version', 64);
            $table->json('criteria');
            $table->json('answers');
            $table->decimal('score', 5, 2);
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at');
            $table->unique(['cycle_id', 'role']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_cycle_submissions');
    }
}
