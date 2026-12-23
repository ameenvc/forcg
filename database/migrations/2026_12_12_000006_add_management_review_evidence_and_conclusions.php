<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddManagementReviewEvidenceAndConclusions extends Migration
{
    public function up()
    {
        foreach (['management_direct_reviews', 'management_review_decisions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->date('effectiveness_due')->nullable();
                $table->text('expected_evidence')->nullable();
                $table->text('effectiveness_result')->nullable();
                $table->timestamp('effectiveness_checked_at')->nullable();
                $table->string('effectiveness_checked_by')->nullable();
            });
        }
        Schema::table('management_direct_reviews', function (Blueprint $table) {
            $table->text('input_evidence')->nullable();
            $table->boolean('escalated')->nullable();
        });
        Schema::create('management_review_iso_conclusions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->string('standard', 24);
            $table->string('edition', 120);
            $table->text('suitability');
            $table->text('adequacy');
            $table->text('effectiveness');
            $table->text('changes')->nullable();
            $table->text('resources')->nullable();
            $table->string('recorded_by');
            $table->timestamps();
            $table->unique(['schedule_id', 'standard']);
            $table->foreign('schedule_id')->references('id')->on('management_review_schedules')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('management_review_iso_conclusions');
        Schema::table('management_direct_reviews', function (Blueprint $table) {
            $table->dropColumn(['input_evidence', 'escalated']);
        });
        foreach (['management_direct_reviews', 'management_review_decisions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['effectiveness_due', 'expected_evidence', 'effectiveness_result', 'effectiveness_checked_at', 'effectiveness_checked_by']);
            });
        }
    }
}
