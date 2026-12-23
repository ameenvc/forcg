<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddContextReviewSchedules extends Migration
{
    public function up()
    {
        Schema::table('context_issues', function (Blueprint $table) {
            $table->date('next_review_on')->nullable()->index();
        });
        Schema::table('context_partiesreqs', function (Blueprint $table) {
            $table->date('next_review_on')->nullable()->index();
            $table->string('source_reference', 500)->nullable();
            $table->string('applicability', 20)->nullable();
            $table->text('applicability_reason')->nullable();
        });
        Schema::create('context_record_reviews', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('record_type', 20);
            $table->unsignedBigInteger('record_id');
            $table->string('reviewer', 255);
            $table->string('outcome', 30);
            $table->text('note');
            $table->date('next_review_on');
            $table->dateTime('reviewed_at');
            $table->index(['record_type', 'record_id', 'id'], 'context_record_reviews_history');
        });
    }

    public function down()
    {
        Schema::dropIfExists('context_record_reviews');
        Schema::table('context_partiesreqs', function (Blueprint $table) {
            $table->dropIndex(['next_review_on']);
            $table->dropColumn(['next_review_on', 'source_reference', 'applicability', 'applicability_reason']);
        });
        Schema::table('context_issues', function (Blueprint $table) {
            $table->dropIndex(['next_review_on']);
            $table->dropColumn('next_review_on');
        });
    }
}
