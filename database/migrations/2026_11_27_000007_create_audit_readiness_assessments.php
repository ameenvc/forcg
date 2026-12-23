<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAuditReadinessAssessments extends Migration
{
    public function up()
    {
        Schema::create('audit_readiness_assessments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('owner_id');
            $table->string('owner_guard', 10);
            $table->string('title', 150);
            $table->text('scope')->nullable();
            $table->longText('checks');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->index(['owner_guard', 'owner_id', 'id'], 'audit_readiness_owner_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('audit_readiness_assessments');
    }
}
