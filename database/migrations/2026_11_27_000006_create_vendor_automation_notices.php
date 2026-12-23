<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorAutomationNotices extends Migration
{
    public function up()
    {
        Schema::create('vendor_automation_notices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('cycle_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('queued_at')->nullable();
            $table->unique(['cycle_id', 'user_id']);
            $table->index('queued_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_automation_notices');
    }
}
