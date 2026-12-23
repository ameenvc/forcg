<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddRiskReviewScheduleAndClosureEvidence extends Migration
{
 public function up(){
  if(!Schema::hasColumn('risks','next_review_date'))Schema::table('risks',function(Blueprint $t){$t->date('next_review_date')->nullable();});
  if(!Schema::hasColumn('mitigations','closure_review_notes'))Schema::table('mitigations',function(Blueprint $t){$t->text('closure_review_notes')->nullable();});
 }
 public function down(){
  // Retain review dates and evidence: rollback must not erase operational history.
 }
}
