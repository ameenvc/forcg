<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssessmentFollowups extends Migration
{
    public function up()
    {
        Schema::create('assessment_followups', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('module', 16);
            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('owner_id');
            $table->string('action');
            $table->string('purpose', 16);
            $table->date('due_on');
            $table->text('evidence')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamps();
            $table->index(['module', 'assessment_id', 'item_id'], 'assessment_followups_item');
            $table->index(['owner_id', 'verified_at', 'due_on'], 'assessment_followups_work');
        });
    }

    public function down()
    {
        Schema::dropIfExists('assessment_followups');
    }
}
