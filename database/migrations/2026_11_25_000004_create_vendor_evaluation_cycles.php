<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorEvaluationCycles extends Migration
{
    public function up()
    {
        Schema::create('vendor_evaluation_cycles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('end_user_id')->nullable();
            $table->unsignedBigInteger('system_compliance_user_id')->nullable();
            $table->unsignedBigInteger('supply_chain_representative_user_id')->nullable();
            $table->timestamp('requested_at');
            $table->date('due_date')->nullable();
            $table->timestamp('superseded_at')->nullable();
            $table->index(['vendor_id', 'superseded_at']);
        });
        Schema::table('vendorhistory', function (Blueprint $table) {
            $table->unsignedBigInteger('evaluation_cycle_id')->nullable()->index();
        });
    }

    public function down()
    {
        Schema::table('vendorhistory', function (Blueprint $table) {
            $table->dropIndex(['evaluation_cycle_id']);
            $table->dropColumn('evaluation_cycle_id');
        });
        Schema::dropIfExists('vendor_evaluation_cycles');
    }
}
