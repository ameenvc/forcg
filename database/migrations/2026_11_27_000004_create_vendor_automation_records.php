<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorAutomationRecords extends Migration
{
    public function up()
    {
        Schema::create('vendor_feed_runs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('state', 20);
            $table->unsignedInteger('row_count')->default(0);
            $table->string('detail', 255)->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('vendor_automation_alerts', function (Blueprint $table) {
            $table->string('alert_key', 100)->primary();
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->string('kind', 40);
            $table->text('message');
            $table->timestamp('first_seen');
            $table->timestamp('last_seen');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('notified_at')->nullable();
        });
        Schema::create('vendor_qualification_expiry', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('vendor_id');
            $table->string('kind', 30);
            $table->string('reference', 150);
            $table->date('expires_on');
            $table->unique(['vendor_id', 'kind']);
        });
        Schema::create('vendor_automation_starts', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id');
            $table->date('due_date');
            $table->unsignedBigInteger('cycle_id');
            $table->primary(['vendor_id', 'due_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_automation_starts');
        Schema::dropIfExists('vendor_qualification_expiry');
        Schema::dropIfExists('vendor_automation_alerts');
        Schema::dropIfExists('vendor_feed_runs');
    }
}
