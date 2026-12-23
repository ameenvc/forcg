<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssessmentWorkflowEvents extends Migration
{
    public function up()
    {
        Schema::create('assessment_workflow_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('module', 16);
            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('actor_id');
            $table->string('actor_name');
            $table->string('stage', 20);
            $table->string('outcome', 30);
            $table->text('comments')->nullable();
            $table->dateTime('occurred_at');
            $table->index(['module', 'assessment_id', 'occurred_at'], 'assessment_workflow_history');
        });
    }

    public function down()
    {
        Schema::dropIfExists('assessment_workflow_events');
    }
}
