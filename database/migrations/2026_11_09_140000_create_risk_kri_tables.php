<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateRiskKriTables extends Migration
{
 public function up(){
  Schema::create('risk_kri_indicators',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedInteger('risk_id')->index();$t->unsignedInteger('owner_id')->index();$t->string('name',190);$t->string('unit',60);$t->string('direction',10);$t->decimal('warning_threshold',18,6);$t->decimal('critical_threshold',18,6);$t->unsignedSmallInteger('interval_days');$t->text('data_source');$t->unsignedInteger('version')->default(1);$t->boolean('archived')->default(false);$t->timestamps();$t->unique(['risk_id','name'],'kri_risk_name');});
  Schema::create('risk_kri_readings',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedBigInteger('indicator_id');$t->date('observed_on');$t->decimal('value',18,6);$t->string('status',15);$t->unsignedInteger('definition_version');$t->text('definition_snapshot');$t->string('evidence_reference',500);$t->text('notes')->nullable();$t->text('correction_reason')->nullable();$t->unsignedInteger('actor_id');$t->string('actor_type',10);$t->string('submission_key',64);$t->timestamps();$t->unique(['indicator_id','submission_key'],'kri_reading_submission');$t->index(['indicator_id','observed_on','id'],'kri_reading_chronology');});
  Schema::create('risk_kri_changes',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedBigInteger('indicator_id')->index();$t->unsignedInteger('actor_id');$t->string('actor_type',10);$t->string('action',20);$t->text('before')->nullable();$t->text('after');$t->text('reason')->nullable();$t->timestamp('created_at');});
 }
 public function down(){Schema::dropIfExists('risk_kri_changes');Schema::dropIfExists('risk_kri_readings');Schema::dropIfExists('risk_kri_indicators');}
}
