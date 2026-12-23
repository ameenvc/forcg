<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use App\Jobs\DeliverModuleReminder;

class ModuleReminderDelivery
{
 public function queue($module,int $recordId,string $kind,string $recipient,$mail,?int $repeatDays=null): bool{
  $recipient=strtolower(trim($recipient));
  if(!Schema::hasTable('module_notification_deliveries')||!filter_var($recipient,FILTER_VALIDATE_EMAIL))return false;
  $days=max(1,$repeatDays??(int)config('module_workflow.reminders.repeat_days',7));$bucket=(int)floor(now()->startOfDay()->timestamp/(86400*$days));
  $key=hash('sha256',implode('|',[$module,$recordId,$kind,strtolower(trim($recipient)),$bucket]));
  try{$claim=DB::transaction(function()use($key,$module,$recordId,$recipient,$kind,$days){
   if(DB::table('module_notification_deliveries')->where(['module'=>$module,'kind'=>$kind,'record_id'=>$recordId,'recipient'=>$recipient,'status'=>'sent'])->where('sent_at','>',now()->subDays($days))->exists())return false;
   $row=DB::table('module_notification_deliveries')->where('delivery_key',$key)->lockForUpdate()->first();
   if($row&&($row->status==='sent'||$row->attempts>=(int)config('module_workflow.reminders.max_attempts',3)||($row->status==='sending'&&$row->updated_at>now()->subMinutes(15)->toDateTimeString())||($row->status==='queued'&&$row->updated_at>now()->subHours(6)->toDateTimeString())))return false;
   if($row)DB::table('module_notification_deliveries')->where('delivery_key',$key)->update(['status'=>'queued','updated_at'=>now()]);
   else DB::table('module_notification_deliveries')->insert(['delivery_key'=>$key,'module'=>$module,'kind'=>$kind,'record_id'=>$recordId,'recipient'=>$recipient,'status'=>'queued','attempts'=>0,'created_at'=>now(),'updated_at'=>now()]);
   return true;
  });}catch(\Illuminate\Database\QueryException $e){if(in_array((string)$e->getCode(),['23000','23505'],true))return false;throw $e;}
  if(!$claim)return false;
  DeliverModuleReminder::dispatch($key,$mail);
  return true;
 }
 public function deliver($key,$mail): void{
  $recipient=DB::transaction(function()use($key){$row=DB::table('module_notification_deliveries')->where('delivery_key',$key)->lockForUpdate()->first();if(!$row||!in_array($row->status,['queued','failed'],true)||$row->attempts>=(int)config('module_workflow.reminders.max_attempts',3))return null;DB::table('module_notification_deliveries')->where('delivery_key',$key)->update(['status'=>'sending','attempts'=>$row->attempts+1,'updated_at'=>now()]);return $row->recipient;});
  if(!$recipient)return;
  $delivery=DB::table('module_notification_deliveries')->where('delivery_key',$key)->first();
  $flag=['risk'=>'riskmanagement','objectives'=>'objectives','vendor'=>'vendormanagement'][$delivery->module]??null;$enabled=DB::table('modenadisable')->first();$eligible=$flag&&$enabled&&(int)($enabled->$flag??0)===1;
  $item=['risk'=>'Reminder For Add Mitigation Actions','objectives'=>'Objective Result Due'][$delivery->module]??null;
  if($eligible&&$item)$eligible=\App\EmailNotification::where('module',$flag)->where('item',$item)->where('is_blocked',false)->exists();
  if($eligible&&$delivery->module==='vendor')$eligible=app(VendorEvaluationReminder::class)->eligible($delivery);
  if($eligible&&$delivery->module==='risk'&&$delivery->kind==='missing-mitigation'){$risk=\App\Risk::where('Rid',$delivery->record_id)->first();$eligible=$risk&&in_array($risk->action_status,['Active Risk','Awaiting Periodic Review'],true)&&!DB::table('mitigations')->where('risk_id',$delivery->record_id)->exists();}
  if($eligible&&$delivery->module==='objectives'){
   $record=DB::table('objectives')->where('Oid',$delivery->record_id)->first();$eligible=$record&&$record->status==='Approved';
   if($eligible){$classification=app(ObjectiveCycleService::class)->describe($record);$eligible=$classification['period']==='current'&&!in_array($classification['lifecycle'],['completed','archived'],true);}
   if($eligible){$schedule=app(ObjectiveSchedule::class)->forRecord($record);$expected=$schedule['next'];$eligible=$expected&&$expected['status']==='overdue'&&$delivery->kind==='result-due:'.$expected['key'];}
  }
  if(!$eligible){DB::table('module_notification_deliveries')->where('delivery_key',$key)->update(['status'=>'cancelled','updated_at'=>now()]);return;}

  try{Mail::to($recipient)->send($mail);DB::table('module_notification_deliveries')->where('delivery_key',$key)->update(['status'=>'sent','sent_at'=>now(),'last_error'=>null,'updated_at'=>now()]);}
  catch(\Exception $e){DB::table('module_notification_deliveries')->where('delivery_key',$key)->update(['status'=>'failed','last_error'=>get_class($e).' ('.$e->getCode().')','updated_at'=>now()]);Log::warning('Module reminder delivery failed.',['delivery_key'=>$key,'exception'=>get_class($e),'code'=>$e->getCode()]);}
 }
}
