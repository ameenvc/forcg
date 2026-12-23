<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReviewDueDateToRiskhistory extends Migration
{
    public function up()
    {
        Schema::table('riskhistory', function (Blueprint $table) {
            $table->date('review_due_date')->nullable()->index();
        });
    }

    public function down()
    {
        Schema::table('riskhistory', function (Blueprint $table) {
            $table->dropIndex(['review_due_date']);
            $table->dropColumn('review_due_date');
        });
    }
}
