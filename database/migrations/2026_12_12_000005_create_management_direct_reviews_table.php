<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateManagementDirectReviewsTable extends Migration
{
    public function up()
    {
        Schema::create('management_direct_reviews', function (Blueprint $table) {
            $table->id();
            $table->uuid('submission_key')->unique();
            $table->string('source', 64)->index();
            $table->string('title');
            $table->string('actor_guard', 10);
            $table->unsignedBigInteger('actor_id');
            $table->string('actor_name');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->text('action')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('completed_by')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'completed_at']);
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('management_direct_reviews');
    }
}
