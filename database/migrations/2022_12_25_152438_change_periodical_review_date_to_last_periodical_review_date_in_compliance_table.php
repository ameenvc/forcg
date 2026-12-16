<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangePeriodicalReviewDateToLastPeriodicalReviewDateInComplianceTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('compliance', function (Blueprint $table) {
            $table->renameColumn('periodical_review_date', 'last_periodical_review_date');
        });
        // Laravel 7-10 renamed through Doctrine DBAL, which turned this TIMESTAMP into DATETIME.
        // Laravel 11+ renames natively and keeps the type, so set DATETIME explicitly.
        Schema::table('compliance', function (Blueprint $table) {
            $table->dateTime('last_periodical_review_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('compliance', function (Blueprint $table) {
            $table->renameColumn('last_periodical_review_date', 'periodical_review_date');
        });
    }
}
