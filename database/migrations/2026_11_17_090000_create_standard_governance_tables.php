<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
class CreateStandardGovernanceTables extends Migration
{
 public function up(){
  Schema::create('standard_profiles',function(Blueprint $t){$t->bigIncrements('id');$t->unsignedBigInteger('standard_id')->unique();$t->string('code')->nullable();$t->string('edition',40)->nullable();$t->string('status',20)->default('active');$t->boolean('subscribed')->default(false);$t->boolean('applicable')->default(false);$t->text('amendments')->nullable();$t->text('scope')->nullable();$t->text('sites')->nullable();$t->text('departments')->nullable();$t->text('clauses')->nullable();$t->timestamps();});
  Schema::create('governance_generation_profiles',function(Blueprint $t){$t->unsignedInteger('id')->primary();$t->string('company_name');$t->text('scope');$t->text('sites');$t->text('processes');$t->text('responsibilities');$t->timestamps();});
  Schema::create('governance_generations',function(Blueprint $t){$t->bigIncrements('id');$t->uuid('submission_token')->unique();$t->unsignedBigInteger('draft_id')->unique();$t->unsignedBigInteger('hub_id')->nullable()->index();$t->string('approval_digest',64)->nullable();$t->string('template_key',60);$t->string('template_version',40);$t->unsignedBigInteger('created_by');$t->longText('snapshot');$t->timestamps();});
  // Existing names and references remain unchanged. Existing selections stay applicable.
  foreach(DB::table('standards')->get() as $s){DB::table('standard_profiles')->insert(['standard_id'=>$s->id,'applicable'=>true,'subscribed'=>false,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);}
  foreach(['ISO 9001:2015'=>['ISO 9001','2015'],'ISO 14001:2015'=>['ISO 14001','2015'],'ISO 45001:2018'=>['ISO 45001','2018']] as $name=>$meta){
   $id=DB::table('standards')->where('name',$name)->value('id');if(!$id){$id=DB::table('standards')->insertGetId(['name'=>$name,'created_at'=>now(),'updated_at'=>now()]);DB::table('standard_profiles')->insert(['standard_id'=>$id,'code'=>$meta[0],'edition'=>$meta[1],'subscribed'=>false,'applicable'=>false,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);}else{DB::table('standard_profiles')->where('standard_id',$id)->update(['code'=>$meta[0],'edition'=>$meta[1]]);}
  }
 }
 public function down(){Schema::dropIfExists('governance_generations');Schema::dropIfExists('governance_generation_profiles');Schema::dropIfExists('standard_profiles');/* Shared standard rows are retained to preserve references. */}
}
