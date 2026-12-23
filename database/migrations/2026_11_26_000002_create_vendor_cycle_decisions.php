<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorCycleDecisions extends Migration
{
    public function up()
    {
        Schema::create('vendor_cycle_decisions', function (Blueprint $table) {
            $table->unsignedBigInteger('cycle_id')->primary();
            $table->string('decision', 20);
            $table->text('reason');
            $table->decimal('score', 5, 2)->nullable();
            $table->string('actor_email');
            $table->timestamp('decided_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_cycle_decisions');
    }
}
