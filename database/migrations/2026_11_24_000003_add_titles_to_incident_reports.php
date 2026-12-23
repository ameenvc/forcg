<?php

use App\Services\IncidentTitles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddTitlesToIncidentReports extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('incident_reports', 'title')) {
            Schema::table('incident_reports', function (Blueprint $table) {
                $table->string('title', IncidentTitles::MAX_LENGTH)->nullable();
            });
        }

        DB::table('incident_reports')->whereNull('title')
            ->select('id', 'report_no', 'incidentdesc', 'incident_type', 'incidentplace', 'area')
            ->chunkById(250, function ($reports) {
                foreach ($reports as $report) {
                    DB::table('incident_reports')->where('id', $report->id)->whereNull('title')
                        ->update(['title' => IncidentTitles::fromReport($report)]);
                }
            });
    }

    public function down()
    {
        // Retain authored and backfilled titles if the application is rolled back.
    }
}
