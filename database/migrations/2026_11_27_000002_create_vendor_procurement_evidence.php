<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorProcurementEvidence extends Migration
{
    public function up()
    {
        Schema::create('vendor_procurement_evidence', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('record_key', 64)->unique();
            $table->unsignedBigInteger('vendor_id');
            $table->string('kind', 20);
            $table->string('source_id', 100);
            $table->string('parent_id', 100)->nullable();
            $table->date('event_date');
            $table->text('payload');
            $table->timestamp('imported_at');
            $table->index(['vendor_id', 'kind', 'event_date'], 'vendor_evidence_period_index');
        });
        Schema::create('vendor_supplier_risks', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('risk_id');
            $table->primary(['vendor_id', 'risk_id']);
        });
        Schema::create('vendor_evaluation_evidence_drafts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('vendor_id');
            $table->date('due_date');
            $table->unsignedBigInteger('cycle_id')->nullable()->unique();
            $table->longText('snapshot');
            $table->timestamp('created_at');
            $table->unique(['vendor_id', 'due_date'], 'vendor_evidence_draft_period_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_evaluation_evidence_drafts');
        Schema::dropIfExists('vendor_supplier_risks');
        Schema::dropIfExists('vendor_procurement_evidence');
    }
}
