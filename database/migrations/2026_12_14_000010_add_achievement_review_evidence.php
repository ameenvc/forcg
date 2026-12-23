<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAchievementReviewEvidence extends Migration
{
    public function up()
    {
        Schema::table('riskhistory', function (Blueprint $table) {
            $table->unsignedBigInteger('review_employee_user_id')->nullable();
            $table->index(['review_employee_user_id', 'created_at'], 'riskhistory_achievement_actor_date');
        });
        Schema::table('compliance_periodic_evaluation_history', function (Blueprint $table) {
            $table->date('review_due_date')->nullable();
        });
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->timestamp('achievement_closed_at')->nullable();
            $table->unsignedBigInteger('achievement_closed_by')->nullable();
        });
    }

    public function down()
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropColumn(['achievement_closed_at', 'achievement_closed_by']);
        });
        Schema::table('riskhistory', function (Blueprint $table) {
            $table->dropIndex('riskhistory_achievement_actor_date');
        });
        Schema::table('riskhistory', function (Blueprint $table) {
            $table->dropColumn('review_employee_user_id');
        });
        Schema::table('compliance_periodic_evaluation_history', function (Blueprint $table) {
            $table->dropColumn('review_due_date');
        });
    }
}
