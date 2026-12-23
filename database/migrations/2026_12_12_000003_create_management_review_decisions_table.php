<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateManagementReviewDecisionsTable extends Migration
{
    public function up()
    {
        Schema::create('management_review_decisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->string('source', 64);
            $table->string('title');
            $table->text('decision')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['schedule_id', 'source']);
            $table->foreign('schedule_id')->references('id')->on('management_review_schedules')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('management_review_decisions');
    }
}
