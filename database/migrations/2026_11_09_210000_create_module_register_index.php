<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateModuleRegisterIndex extends Migration
{
 public function up(){
  Schema::create('module_register_index',function(Blueprint $t){$t->bigIncrements('id');$t->string('module',20);$t->unsignedInteger('record_id');$t->string('reference',100)->nullable();$t->string('name',255);$t->unsignedInteger('department_id')->nullable();$t->unsignedInteger('division_id')->nullable();$t->unsignedInteger('area_id')->nullable();$t->string('status',80)->nullable();$t->string('rank',20)->nullable();$t->string('riskgroup',255)->nullable();$t->string('cycle_scope',20)->nullable();$t->integer('cycle_year')->nullable();$t->string('series_key',80)->nullable();$t->string('outcome',30)->nullable();$t->date('due_date')->nullable();$t->text('owner_ids');$t->text('search_text');$t->longText('payload');$t->timestamp('updated_at');$t->unique(['module','record_id'],'register_record');$t->index(['module','cycle_scope','department_id','record_id'],'register_cycle_department');$t->index(['module','status','rank','record_id'],'register_status_rank');$t->index(['module','due_date','record_id'],'register_due');$t->index(['module','cycle_year','series_key'],'register_series');});
  Schema::create('module_register_builds',function(Blueprint $t){$t->string('module',20)->primary();$t->unsignedInteger('source_count');$t->integer('cycle_epoch')->nullable();$t->timestamp('updated_at');});
 }
 public function down(){Schema::dropIfExists('module_register_builds');Schema::dropIfExists('module_register_index');}
}
