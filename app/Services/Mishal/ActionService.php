<?php
namespace App\Services\Mishal;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

/** Durable, actor-bound plans. Chat and AI responses can never authorize execution. */
class ActionService
{
 private function company():string{return hash('sha256',DB::connection()->getDatabaseName().'|'.config('database.default'));}
 private function actor():array{return [Auth::guard('admin')->check()?'admin':'user',Auth::guard('admin')->check()?Auth::guard('admin')->id():Auth::id()];}
 private function catalog(){return app(ActionCatalog::class);}
 private function query($id){[$guard,$user]=$this->actor();return DB::table('mishal_action_runs')->where('id',$id)->where('company_hash',$this->company())->where('actor_type',$guard)->where('actor_id',$user);}
 private function row($id,$lock=false){abort_unless($this->catalog()->installed(),503,'Action planning needs setup.');$q=$this->query($id);$row=$lock?$q->lockForUpdate()->first():$q->first();abort_unless($row,404);$this->catalog()->assertAllowed($row->tool);return $row;}
 private function editable($row,$version){abort_unless(in_array($row->state,['collecting','ready'],true),409,'This task is already completed or cancelled.');abort_if(Carbon::parse($row->expires_at)->lte(now()),410,'This plan expired. Start a new task.');abort_unless((int)$row->version===(int)$version,409,'This plan changed. Refresh it before continuing.');}
 public function start($tool,$message='',array $proposed=[]):array
 {
  $this->catalog()->assertAllowed($tool);$adapter=$this->catalog()->adapter($tool);$schema=$adapter->schema($tool);$fields=$adapter->seed($tool,$message,[],$schema);
  foreach (ActionFields::groundedPrefill($proposed,$schema,$message) as $key=>$value) {
   if (($fields[$key]??'')==='' || ($fields[$key]??null)===[]) $fields[$key]=$value;
  }
  $fields=ActionFields::validate($fields,$schema);
  [$guard,$user]=$this->actor();$id=(string)Str::uuid();DB::table('mishal_action_runs')->insert(['id'=>$id,'company_hash'=>$this->company(),'actor_type'=>$guard,'actor_id'=>$user,'tool'=>$tool,'state'=>'collecting','version'=>1,'fields'=>json_encode($fields),'expires_at'=>now()->addHour(),'created_at'=>now(),'updated_at'=>now()]);
  if($tool==='audit.schedule'&&!ActionFields::missing($fields,$schema))return $this->update($id,1,[]);
  return $this->show($id);
 }
 public function recent():array{
  if(!$this->catalog()->installed()||!config('mishal.actions_enabled',true))return [];
  [$guard,$user]=$this->actor();return DB::table('mishal_action_runs')->where('company_hash',$this->company())->where('actor_type',$guard)->where('actor_id',$user)->orderByDesc('updated_at')->limit(5)->get()->filter(function($r){return $this->catalog()->allowed($r->tool);})->map(function($r){return ['id'=>$r->id,'label'=>ActionCatalog::TOOLS[$r->tool][1],'state'=>$r->state];})->values()->all();
 }
 public function show($id):array{return $this->present($this->row($id));}
 private function present($row):array
 {
  $fields=json_decode($row->fields,true);$schema=in_array($row->state,['executed','cancelled'],true)?[]:$this->catalog()->adapter($row->tool)->schema($row->tool);$missing=ActionFields::missing($fields,$schema);$stored=$row->preview?json_decode($row->preview,true):[];$issues=$stored['issues']??[];
  return ['id'=>$row->id,'tool'=>$row->tool,'label'=>ActionCatalog::TOOLS[$row->tool][1],'state'=>$row->state,'version'=>(int)$row->version,'expires_at'=>Carbon::parse($row->expires_at)->toIso8601String(),'fields'=>$fields,'schema'=>$schema,'question'=>$issues?implode(' ',array_merge(...array_values($issues))):($missing?'Please provide '.$missing[0]['label'].'.':'Review the details and prepare the plan.'),'issues'=>$issues,'preview'=>$row->state==='ready'?array_diff_key($stored,['data'=>true,'parent_version'=>true]):null,'result'=>$row->result?json_decode($row->result,true):null];
 }
 public function update($id,$version,array $patch,?string $reply=null):array
 {
  return DB::transaction(function()use($id,$version,$patch,$reply){$row=$this->row($id,true);$this->editable($row,$version);$adapter=$this->catalog()->adapter($row->tool);$schema=$adapter->schema($row->tool);$fields=json_decode($row->fields,true);
   if($reply!==null && $adapter instanceof AuditAction){
    $revision=$adapter->dateRevision($reply,$fields);
    if($revision){$patch=array_replace($patch,$revision);$reply=null;}
   }
   if($reply!==null){$missing=ActionFields::missing($fields,$schema);if(!$missing&&$row->preview){$issues=json_decode($row->preview,true)['issues']??[];$key=explode('.',array_key_first($issues)??'')[0];$missing=array_values(array_filter($schema,function($field)use($key){return $field['key']===$key;}));}if($missing){$parsed=ActionFields::parseReply($reply,$missing[0]);if($parsed===null)throw \Illuminate\Validation\ValidationException::withMessages([$missing[0]['key']=>'Choose a listed option or enter the requested format.']);$patch[$missing[0]['key']]=$parsed;}}
   $fields=ActionFields::validate(array_replace($fields,$patch),$schema);$ready=!ActionFields::missing($fields,$schema);$preview=null;if($ready){try{$preview=$adapter->prepare($row->tool,$fields);}catch(\Illuminate\Validation\ValidationException $e){$ready=false;$preview=['issues'=>$e->errors()];}}
   $this->query($id)->update(['fields'=>json_encode($fields),'preview'=>$preview?json_encode($preview):null,'state'=>$ready?'ready':'collecting','version'=>$row->version+1,'updated_at'=>now()]);return $this->show($id);
  });
 }
 public function cancel($id,$version):array
 {
  return DB::transaction(function()use($id,$version){$row=$this->row($id,true);$this->editable($row,$version);$this->query($id)->update(['state'=>'cancelled','version'=>$row->version+1,'updated_at'=>now()]);return $this->show($id);});
 }
 public function confirm($id,$version):array
 {
  return DB::transaction(function()use($id,$version){$row=$this->row($id,true);
   // Network retries return the original receipt; they never repeat business writes.
   if($row->state==='executed')return $this->present($row);
   $this->editable($row,$version);abort_unless($row->state==='ready'&&$row->preview,409,'Prepare and review a complete plan first.');
   DB::table('modenadisable')->lockForUpdate()->first();$this->catalog()->assertAllowed($row->tool);
   if($row->tool==='audit.schedule')DB::table('mishal_action_counters')->where('key','audit')->lockForUpdate()->first();
   if($row->tool==='mitigation.create')DB::table('risks')->where('Rid',json_decode($row->fields,true)['risk_id'])->lockForUpdate()->first();
   $adapter=$this->catalog()->adapter($row->tool);$current=$adapter->prepare($row->tool,json_decode($row->fields,true));$reviewed=json_decode($row->preview,true);
   abort_unless(hash_equals(hash('sha256',json_encode($reviewed)),hash('sha256',json_encode($current))),409,'Source records or scheduling availability changed. Prepare the plan again and review it.');
   $result=$adapter->execute($row->tool,$current,$row->id);$result['completed_at']=now()->toIso8601String();
   $this->query($id)->update(['state'=>'executed','result'=>json_encode($result),'version'=>$row->version+1,'updated_at'=>now()]);return $this->show($id);
  });
 }
}
