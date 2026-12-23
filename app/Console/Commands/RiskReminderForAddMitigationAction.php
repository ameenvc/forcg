<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Risk;
use App\User;
use App\EmailNotification;
use App\EmailNotificationsUserDetails;
use App\Mail\ReminderForAddMitigationAction;
use App\Services\ModuleReminderDelivery;
use App\Http\Controllers\BaseController;

class RiskReminderForAddMitigationAction extends Command
{
 protected $signature='riskreminderforaddmitigationaction:daily';
 protected $description='Queue deduplicated reminders for active assessed risks missing mitigation actions.';
 public function handle(){
  if(!isModuleEnabled('riskmanagement'))return 0;
  if(!Schema::hasTable('module_notification_deliveries')){$this->warn('Run the module workflow migration before enabling reminder delivery.');return 0;}
  $notification=EmailNotification::where('module','riskmanagement')->where('item','Reminder For Add Mitigation Actions')->where('is_blocked',false)->first();if(!$notification)return 0;
  $users=User::get(['id','name','email'])->keyBy('email');
  $extraIds=EmailNotificationsUserDetails::where('notification_id',$notification->id)->pluck('user_id');
  $repeatDays=$notification->reminderIntervalDays();
  $extras=User::whereIn('id',$extraIds)->pluck('email')->all();$queued=0;
  Risk::whereIn('rank',['High','Moderate'])->whereIn('action_status',['Active Risk','Awaiting Periodic Review'])->where('created_at','<=',now()->subDays((int)config('module_workflow.reminders.initial_days',6)))->whereNotExists(function($q){$q->select(DB::raw(1))->from('mitigations')->whereColumn('mitigations.risk_id','risks.Rid');})->orderBy('Rid')->chunk(100,function($risks)use($users,$extras,$notification,$repeatDays,&$queued){
   foreach($risks as $risk){
    $owners=array_map('trim',explode(',',(string)$risk->risk_owner));$recipients=array_unique(array_merge($owners,$extras));
    foreach($recipients as $email){$user=$users->get($email);if(!$user)continue;
     $data=['risk_name'=>$risk->riskname,'risk_owner'=>$user->name,'item'=>$notification->item,'email_content'=>str_replace('[Risk Name]',$risk->riskname,$notification->email_content),'rid'=>$risk->grp_id,'risklevel'=>$risk->rank,'description'=>$risk->riskdec,'addeddate'=>date('d-m-Y',strtotime($risk->created_at)),'app_url'=>BaseController::addSlashToEndOfURL(),'riskid'=>$risk->Rid];
     if(app(ModuleReminderDelivery::class)->queue('risk',$risk->Rid,'missing-mitigation',$email,new ReminderForAddMitigationAction($data),$repeatDays))$queued++;
    }
   }
  });
  $this->info($queued.' reminder deliveries queued.');return 0;
 }
}
