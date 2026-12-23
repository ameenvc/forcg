<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateRiskControlTestingTables extends Migration
{
 public function up(){
  Schema::create('risk_controls',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedInteger('risk_id')->index();$t->string('name',190);$t->unsignedInteger('owner_id')->index();$t->unsignedInteger('tester_id')->index();$t->string('control_type',20);$t->string('execution',20);$t->text('description');$t->text('testing_method');$t->text('expected_result');$t->unsignedSmallInteger('interval_days');$t->unsignedInteger('version')->default(1);$t->boolean('archived')->default(false);$t->timestamps();$t->unique(['risk_id','name'],'risk_control_name');});
  Schema::create('risk_control_tests',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedBigInteger('control_id');$t->date('tested_on');$t->unsignedInteger('definition_version');$t->text('definition_snapshot');$t->string('outcome',30);$t->text('test_scope');$t->text('findings');$t->string('evidence_reference',500);$t->text('correction_reason')->nullable();$t->string('review_state',20)->default('pending');$t->text('review_notes')->nullable();$t->unsignedInteger('reviewer_id')->nullable();$t->string('reviewer_type',10)->nullable();$t->timestamp('reviewed_at')->nullable();$t->unsignedInteger('actor_id');$t->string('actor_type',10);$t->string('submission_key',64);$t->timestamps();$t->unique(['control_id','submission_key'],'control_test_submission');$t->index(['control_id','tested_on','id'],'control_test_chronology');$t->index(['control_id','definition_version','tested_on','id'],'control_test_definition');$t->index(['control_id','review_state'],'control_test_review_queue');});
  Schema::create('risk_control_changes',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedBigInteger('control_id')->index();$t->unsignedInteger('actor_id');$t->string('actor_type',10);$t->string('action',20);$t->text('before')->nullable();$t->text('after');$t->text('reason')->nullable();$t->timestamp('created_at');});
 }
 public function down(){Schema::dropIfExists('risk_control_changes');Schema::dropIfExists('risk_control_tests');Schema::dropIfExists('risk_controls');}
}
