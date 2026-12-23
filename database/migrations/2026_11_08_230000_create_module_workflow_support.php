<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateModuleWorkflowSupport extends Migration
{
 public function up(){
  Schema::create('module_form_drafts',function(Blueprint $t){$t->bigIncrements('id');$t->string('owner_type',12);$t->unsignedBigInteger('owner_id');$t->string('module',20);$t->string('form_key',64);$t->longText('payload');$t->unsignedInteger('version')->default(1);$t->timestamps();$t->unique(['owner_type','owner_id','module','form_key'],'module_draft_owner_unique');});
  Schema::create('module_workflow_events',function(Blueprint $t){$t->bigIncrements('id');$t->string('module',20);$t->unsignedBigInteger('record_id');$t->string('action',80);$t->string('actor_type',12);$t->unsignedBigInteger('actor_id');$t->longText('changes');$t->timestamps();$t->index(['module','record_id','id']);});
  Schema::create('module_write_requests',function(Blueprint $t){$t->string('request_key',64)->primary();$t->string('fingerprint',64);$t->text('redirect_url')->nullable();$t->timestamps();});
  Schema::create('module_notification_deliveries',function(Blueprint $t){$t->string('delivery_key',64)->primary();$t->string('module',20);$t->string('kind',60);$t->unsignedBigInteger('record_id');$t->string('recipient',190);$t->string('status',20);$t->unsignedInteger('attempts')->default(0);$t->timestamp('sent_at')->nullable();$t->text('last_error')->nullable();$t->timestamps();$t->index(['module','record_id']);});
  if(Schema::hasTable('email_notifications')&&!\Illuminate\Support\Facades\DB::table('email_notifications')->where(['module'=>'objectives','item'=>'Objective Result Due'])->exists())\Illuminate\Support\Facades\DB::table('email_notifications')->insert(['module'=>'objectives','item'=>'Objective Result Due','description'=>'Reminder for overdue objective reporting periods. Enable after confirming reporting dates and frequency.','email_content'=>'A reporting period is overdue. Open the objective and record results.','is_blocked'=>true,'created_at'=>now(),'updated_at'=>now()]);
 }
 public function down(){foreach(['module_notification_deliveries','module_write_requests','module_workflow_events','module_form_drafts'] as $table)Schema::dropIfExists($table);}
}
