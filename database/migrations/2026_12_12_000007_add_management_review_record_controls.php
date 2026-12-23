<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddManagementReviewRecordControls extends Migration
{
    public function up()
    {
        Schema::table('management_review_schedules', function (Blueprint $table) {
            $table->longText('agenda_snapshot')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->string('archived_by')->nullable();
        });
        Schema::table('management_review_decisions', function (Blueprint $table) {
            $table->string('disposition', 20)->nullable();
            $table->date('original_due_date')->nullable();
            $table->text('completion_evidence')->nullable();
            $table->string('completed_by')->nullable();
        });
        Schema::table('management_direct_reviews', function (Blueprint $table) {
            $table->text('completion_evidence')->nullable();
        });
        Schema::table('management_agenda_reviews', function (Blueprint $table) {
            $table->date('response_due')->nullable();
            $table->text('response_note')->nullable();
        });
    }

    public function down()
    {
        Schema::table('management_direct_reviews', function (Blueprint $table) {
            $table->dropColumn('completion_evidence');
        });
        Schema::table('management_review_decisions', function (Blueprint $table) {
            $table->dropColumn(['disposition', 'original_due_date', 'completion_evidence', 'completed_by']);
        });
        Schema::table('management_agenda_reviews', function (Blueprint $table) {
            $table->dropColumn(['response_due', 'response_note']);
        });
        Schema::table('management_review_schedules', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['agenda_snapshot', 'archived_at', 'archived_by']);
        });
    }
}
