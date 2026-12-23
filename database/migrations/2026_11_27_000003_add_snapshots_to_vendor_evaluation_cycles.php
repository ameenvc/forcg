<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSnapshotsToVendorEvaluationCycles extends Migration
{
    public function up()
    {
        Schema::table('vendor_evaluation_cycles', function (Blueprint $table) {
            $table->longText('procurement_snapshot')->nullable();
            $table->longText('rubric_snapshot')->nullable();
        });
        DB::table('vendor_evaluation_evidence_drafts')->whereNotNull('cycle_id')->chunkById(100, function ($drafts) {
            foreach ($drafts as $draft) {
                DB::table('vendor_evaluation_cycles')->where('id', $draft->cycle_id)->update(['procurement_snapshot' => $draft->snapshot]);
            }
        });
    }

    public function down()
    {
        Schema::table('vendor_evaluation_cycles', function (Blueprint $table) {
            $table->dropColumn(['procurement_snapshot', 'rubric_snapshot']);
        });
    }
}
