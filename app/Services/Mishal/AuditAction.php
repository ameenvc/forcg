<?php
namespace App\Services\Mishal;

use App\Services\StandardsRegister;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Audits are planned only. History supplies suggestions, never approvals or past dates. */
class AuditAction
{
 public function schema($tool):array
 {
  foreach(['audit','departments','auditors','standards','users'] as $table)abort_unless(Schema::hasTable($table),503,'Audit scheduling needs module setup.');
  abort_unless(Schema::hasColumn('audit','id'),503,'Audit scheduling needs the current audit schema.');
  $f=ActionFields::class;
  $departments=DB::table('departments')->where('is_active',1)->orderBy('departmentname')->pluck('departmentname','id')->all();
  $users=\App\User::where('approved',true)->where('is_email_verified',true)->get();
  $contacts=[];foreach($users as $user)$contacts[]=['value'=>(string)$user->id,'label'=>$user->name.' · '.$user->email];
  return [$f::field('coverage','Department scope','select',$f::options(['selected'=>'Selected departments','all'=>'All active departments'])),$f::field('departments','Departments','multi',$f::options($departments)),
   $f::field('start','Scheduling window starts','date'),$f::field('end','Scheduling window ends','date'),
   $f::field('time','Start time (company local time)','time'),$f::field('hours','Hours per department audit','number'),
   $f::field('standards','Standards (leave blank to reuse each department’s last audit)','multi',$f::options(app(StandardsRegister::class)->choices()->pluck('name','name')->all()),false),
   $f::field('auditors','Auditors (leave blank to reuse eligible history)','multi',$f::options(DB::table('auditors')->whereNotNull('email')->pluck('auditorsname','id')->all()),false),
   $f::field('contacts','Auditees (leave blank to reuse eligible history)','multi',$contacts,false),
   $f::field('focus','Audit focus (leave blank to reuse history)','textarea',[],false)];
 }
 public function seed($tool,$message,array $fields,array $schema):array
 {
  $options=array_column($schema,'options','key')['departments'];$fields['coverage']='selected';
  if(preg_match('/all\s+(?:active\s+)?departments?/i',$message)){$fields['coverage']='all';$fields['departments']=array_column($options,'value');}
  else foreach($options as $option)if(preg_match('/(?<![\p{L}\p{N}])'.preg_quote($option['label'],'/').'(?![\p{L}\p{N}])/iu',$message))$fields['departments'][]=$option['value'];
  if(preg_match('/\bon (\d{4}-\d{2}-\d{2})\b/i',$message,$date)){
   $fields['start']=$date[1];
   $fields['end']=$date[1];
  }elseif(preg_match('/\bfrom (\d{4}-\d{2}-\d{2}) (?:to|through) (\d{4}-\d{2}-\d{2})\b/i',$message,$dates)){
   $fields['start']=$dates[1];
   $fields['end']=$dates[2];
  }
  if(empty($fields['start']) && preg_match('/\bnext week\b/i',$message)){
   $week=now()->addWeek()->startOfWeek();
   $fields['start']=$week->toDateString();
   $fields['end']=$week->copy()->endOfWeek()->toDateString();
  }
  if(preg_match('/\bat ((?:[01]\d|2[0-3]):[0-5]\d)\b/i',$message,$time))$fields['time']=$time[1];
  if(preg_match('/\bfor (\d+(?:\.\d+)?) hours?\b/i',$message,$duration))$fields['hours']=$duration[1];
  return $fields;
 }
 public function dateRevision(string $message, array $fields): array
 {
  if (!preg_match('/^\s*(?:please )?(?:move|reschedule|change) (?:it|the audit|the date) to (\d{4}-\d{2}-\d{2}|monday|tuesday|wednesday|thursday|friday)[.!?]?$/i', $message, $match)) {
   return [];
  }
  $date = $match[1];
  if (ctype_alpha($date)) {
   $anchor = !empty($fields['start']) ? Carbon::parse($fields['start']) : now();
   $date = $anchor->copy()->next($date)->toDateString();
  }
  return ['start' => $date, 'end' => $date];
 }

 private function fail($field,$message){throw ValidationException::withMessages([$field=>$message]);}
 public function prepare($tool,array $fields):array
 {
  $schema=$this->schema($tool);$fields=ActionFields::validate($fields,$schema,true);
  $start=Carbon::parse($fields['start'])->startOfDay();$end=Carbon::parse($fields['end'])->startOfDay();
  if($start->lt(now()->startOfDay())||$end->lt($start)||(int)abs($start->diffInDays($end))>366)$this->fail('start','Choose a future scheduling window of no more than one year.');
  $hours=(float)$fields['hours'];$minutes=Carbon::createFromFormat('H:i',$fields['time']);
  if($hours<=0||$hours>12||$minutes->hour*60+$minutes->minute+$hours*60>1440)$this->fail('hours','Use 0–12 hours and finish within the same day.');
  $departments=DB::table('departments')->where('is_active',1)->when($fields['coverage']!=='all',function($q)use($fields){$q->whereIn('id',$fields['departments']);})->orderBy('id')->get();
  $users=\App\User::where('approved',true)->where('is_email_verified',true)->get();$roster=DB::table('auditors')->get();$validStandards=array_column(array_column($schema,'options','key')['standards'],'value');
  $cursor=$start->copy();$rows=[];$summary=[];
  foreach($departments as $department){
   $history=app(AuditHistory::class)->latestForDepartment((int) $department->id);
   $split=function($value){return array_values(array_filter(array_map('trim',explode(',',(string)$value))));};
   $standards=$fields['standards']?:array_values(array_intersect($split($history->scope??''),$validStandards));
   $auditors=$fields['auditors']?$roster->whereIn('id',$fields['auditors']):$roster->whereIn('email',$split($history->email??''));
   $auditors=$auditors->filter(function($a){return filter_var($a->email,FILTER_VALIDATE_EMAIL);});
   $contacts=$fields['contacts']?$users->whereIn('id',$fields['contacts']):$users->filter(function($u)use($history,$split,$users){return in_array($u->name,$split($history->contact??''),true)&&$users->where('name',$u->name)->count()===1;});
   if(!$standards)$this->fail('standards','Choose current standards for '.$department->departmentname.'. Its history has none eligible.');
   if($auditors->isEmpty())$this->fail('auditors','Choose current auditors for '.$department->departmentname.'.');
   if($contacts->isEmpty())$this->fail('contacts','Choose active auditees for '.$department->departmentname.'.');
   if(!$users->contains('email',$department->hod))$this->fail('departments','Set an active head of department for '.$department->departmentname.' before scheduling.');
   $focus=$fields['focus']?:($history->focus??'');if(!$focus)$this->fail('focus','Enter an audit focus for '.$department->departmentname.'.');
   while($cursor->lte($end)){
    $date=$cursor->toDateString();if(!$cursor->isWeekend()&&!$this->conflict($date,$fields['time'],$hours,$department->id,$auditors->pluck('email')->all(),$contacts->pluck('name')->all())&&Carbon::parse($date.' '.$fields['time'])->gt(now()))break;$cursor->addDay();
   }
   if($cursor->gt($end))$this->fail('end','There are not enough conflict-free weekdays. Extend the scheduling window.');
   $data=['department'=>$department->id,'division_id'=>0,'area_id'=>0,'hod'=>$department->hod,'scope'=>implode(',',$standards).',','auditors'=>implode(',',$auditors->pluck('auditorsname')->all()),'email'=>implode(',',$auditors->pluck('email')->all()),'contact'=>implode(',',$contacts->pluck('name')->all()),'time'=>$fields['time'],'date'=>$cursor->toDateString(),'enddate'=>$cursor->toDateString(),'focus'=>$focus,'quarter'=>'Q'.$cursor->quarter,'budgeted'=>$hours,'status'=>'Planned','planned'=>'YES'];
   $rows[]=$data;$summary[]=['label'=>$department->departmentname.' · '.$cursor->toDateString().' '.$fields['time'],'value'=>implode(', ',$standards).' | Auditors: '.$data['auditors'].' | Auditees: '.$data['contact'].' | Focus: '.$focus.' | '.$hours.' hours'.($history?' | History: '.$history->aud_id:' | New plan')];$cursor->addDay();
  }
  return ['data'=>$rows,'summary'=>$summary,'record_count'=>count($rows),'notices'=>['One department per available weekday, using company local time.','History reuses only current standards, auditors and active auditees. Dates are newly planned. Divisions, areas and checklists are not copied; review them in the audit record.','Creates Planned audits only. No approvals or email invitations are sent by this action.']];
 }
 private function conflict($date,$time,$hours,$department,$emails,$contacts):bool
 {
  $start=Carbon::parse($date.' '.$time);$finish=$start->copy()->addMinutes((int)ceil($hours*60));
  foreach(DB::table('audit')->where('date','<=',$date)->where('enddate','>=',$date)->whereNotIn('status',['Cancelled','Completed','Permanently closed','Archived'])->get() as $existing){
   $split=function($v){return array_filter(array_map('trim',explode(',',(string)$v)));};
   if((int)$existing->department!==(int)$department&&!array_intersect($emails,$split($existing->email))&&!array_intersect($contacts,$split($existing->contact)))continue;
   // Unknown durations and multi-day bookings reserve the whole date.
   if($existing->date!==$existing->enddate||!$existing->time||!(float)$existing->budgeted)return true;
   $other=Carbon::parse($date.' '.$existing->time);$otherEnd=$other->copy()->addMinutes((int)ceil((float)$existing->budgeted*60));if($start->lt($otherEnd)&&$finish->gt($other))return true;
  }return false;
 }
 public function execute($tool,array $prepared,$runId):array
 {
  $records=[];foreach($prepared['data'] as $data){$data['created_at']=now();$data['updated_at']=now();$record=app(\App\Services\AuditScheduleWriter::class)->create($data);$records[]=['id'=>$record->id,'reference'=>$record->aud_id,'url'=>route('audit.record',$record->id)];}
  return ['records'=>$records,'message'=>'Planned audit schedules created. Open each record to review its detailed scope and checklists.'];
 }
}
