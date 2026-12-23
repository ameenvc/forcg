<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateManagementAgendaReviewsTable extends Migration
{
    public function up()
    {
        Schema::create('management_agenda_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->string('topic_kind', 16);
            $table->unsignedBigInteger('topic_id');
            $table->text('topic_title');
            $table->unsignedBigInteger('reviewer_id');
            $table->string('requested_by');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['schedule_id', 'topic_kind', 'topic_id', 'reviewer_id'], 'management_agenda_reviewer_unique');
            $table->index(['reviewer_id', 'reviewed_at']);
            $table->foreign('schedule_id')->references('id')->on('management_review_schedules')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('management_agenda_reviews');
    }
}
