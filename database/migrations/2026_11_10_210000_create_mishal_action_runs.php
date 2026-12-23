<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
class CreateMishalActionRuns extends Migration
{
 public function up(){
  Schema::create('mishal_action_runs',function(Blueprint $t){$t->uuid('id')->primary();$t->string('company_hash',64);$t->string('actor_type',10);$t->unsignedBigInteger('actor_id');$t->string('tool',60);$t->string('state',20)->default('collecting');$t->unsignedInteger('version')->default(1);$t->longText('fields');$t->longText('preview')->nullable();$t->longText('result')->nullable();$t->dateTime('expires_at');$t->timestamps();$t->index(['actor_type','actor_id','state']);});
  Schema::create('mishal_action_counters',function(Blueprint $t){$t->string('key',40)->primary();$t->unsignedBigInteger('number')->default(0);});
  DB::table('mishal_action_counters')->insert(['key'=>'audit','number'=>0]);
 }
 public function down(){if(DB::table('mishal_action_runs')->where('state','executed')->exists())throw new \RuntimeException('Executed action receipts must be retained. Archive them before removing this feature.');Schema::dropIfExists('mishal_action_runs');Schema::dropIfExists('mishal_action_counters');}
}
