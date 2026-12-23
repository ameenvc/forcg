<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBriefSnapshotToManagementReviewSchedules extends Migration
{
    public function up()
    {
        Schema::table('management_review_schedules', function (Blueprint $table) {
            $table->longText('brief_snapshot')->nullable();
        });
    }

    public function down()
    {
        Schema::table('management_review_schedules', function (Blueprint $table) {
            $table->dropColumn('brief_snapshot');
        });
    }
}
