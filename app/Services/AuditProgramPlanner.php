<?php
namespace App\Services;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Prepares a reviewable coverage plan; never writes schedules or invents people. */
class AuditProgramPlanner
{
 public function directories():array{return [
  'departments'=>DB::table('departments')->where('is_active',1)->orderBy('departmentname')->get(),
  'auditors'=>DB::table('auditors')->orderBy('auditorsname')->get(),
  'users'=>User::where('approved',true)->where('is_email_verified',true)->orderBy('name')->get(),
  'standards'=>app(StandardsRegister::class)->choices()
 ];}
 public function existing($department,$year){$query=DB::table('audit')->where('department',$department)->where('year',$year);if(Schema::hasColumn('audit','archived'))$query->where(function($q){$q->whereNull('archived')->orWhere('archived','!=','YES');});return $query->orderByDesc('id')->first();}
 private function permittedDay(Carbon $date,$week):bool{return $week==='calendar'||($week==='sun_thu'?!in_array($date->dayOfWeek,[5,6]):!in_array($date->dayOfWeek,[0,6]));}
 private function nextSlot(Carbon $date,int $spacing,string $week):Carbon{for($n=0;$n<$spacing;$n++){do{$date->addDay();}while(!$this->permittedDay($date,$week));}return $date;}
 public function prepare(array $settings,array $directories):array{
  $departments=$directories['departments'];if($departments->isEmpty())throw \Illuminate\Validation\ValidationException::withMessages(['department'=>'Activate at least one department before preparing an audit plan.']);abort_if($departments->count()>200,422,'Plan up to 200 active departments in one submission.');
  $date=Carbon::createFromFormat('!Y-m-d',$settings['start_date']);$year=$date->year;$week=$settings['working_week'];while(!$this->permittedDay($date,$week))$date->addDay();
  $latest=[];$history=DB::table('audit')->whereIn('department',$departments->pluck('id'))->where('date','<',$settings['start_date']);if(Schema::hasColumn('audit','archived'))$history->where(function($q){$q->whereNull('archived')->orWhere('archived','!=','YES');});
  foreach($history->orderByDesc('date')->orderByDesc('id')->cursor() as $row)if(!isset($latest[$row->department]))$latest[$row->department]=$row;
  $standardNames=$directories['standards']->pluck('name')->all();$rows=[];
  foreach($departments as $department){$previous=$latest[$department->id]??null;$existing=$this->existing($department->id,$year);$notes=[];
   $scope=!empty($settings['scope'])?$settings['scope']:array_values(array_intersect(array_filter(array_map('trim',explode(',',(string)($previous->scope??'')))),$standardNames));
   if(!$scope&&count($standardNames)===1){$scope=$standardNames;$notes[]='Uses the only configured standard; confirm applicability.';}
   $auditorIds=!empty($settings['auditor_ids'])?array_map('intval',$settings['auditor_ids']):[];
   if(!$auditorIds&&$previous)foreach(array_filter(array_map('trim',explode(',',(string)$previous->email))) as $email){$matches=$directories['auditors']->filter(function($person)use($email){return strtolower(trim($person->email))===strtolower($email)&&filter_var($person->email,FILTER_VALIDATE_EMAIL);});if($matches->count()===1)$auditorIds[]=$matches->first()->id;}
   $contactIds=[];if($previous)foreach(array_filter(array_map('trim',explode(',',(string)$previous->contact))) as $name){$matches=$directories['users']->where('name',$name);if($matches->count()===1)$contactIds[]=$matches->first()->id;}
   $head=$directories['users']->firstWhere('email',$department->hod);if(!$contactIds&&$head){$contactIds=[$head->id];$notes[]='Department head proposed as auditee; confirm availability.';}
   $duration=0;if($previous){try{$start=Carbon::createFromFormat('!Y-m-d',(string)$previous->date);$end=Carbon::createFromFormat('!Y-m-d',(string)$previous->enddate);if($end>=$start)$duration=min(30,(int)abs($start->diffInDays($end)));}catch(\Throwable $e){}}
   $end=$date->copy()->addDays($duration);$hours=$settings['budgeted']??null;if(!$hours)$hours=is_numeric($previous->budgeted??null)&&$previous->budgeted>0&&$previous->budgeted<=10000?$previous->budgeted:4;
   $focus=trim(strip_tags((string)($previous->focus??'')));$oldScope=array_values(array_intersect(array_filter(array_map('trim',explode(',',(string)($previous->scope??'')))),$standardNames));if($previous&&(array_diff($scope,$oldScope)||array_diff($oldScope,$scope))){$focus='';$notes[]='Scope changed: review the newly drafted focus and clause references.';}if(!$focus)$focus=app(AuditFocusDraft::class)->guided($department->departmentname,$scope)['focus'];
   if(!$head)$notes[]='No active department head is configured. Assigned auditees can review this schedule.';if(!$scope)$notes[]='Choose current standards.';if(!$auditorIds)$notes[]='Choose auditors.';if(!$contactIds)$notes[]='Choose auditees.';if($date->year!==$year||$end->year!==$year)$notes[]='Dates leave the target year; adjust before submission.';
   $emails=$directories['auditors']->whereIn('id',$auditorIds)->pluck('email')->all();if(array_filter($emails,function($email){return !filter_var($email,FILTER_VALIDATE_EMAIL);}))$notes[]='An auditor has an invalid email address; update the roster or choose another auditor.';$auditeeEmails=$directories['users']->whereIn('id',$contactIds)->pluck('email')->all();if(array_intersect($emails,array_merge($auditeeEmails,[$department->hod])))$notes[]='Check auditor independence: an auditor is also the head or an auditee.';
   $rows[]=['department'=>$department->id,'department_name'=>$department->departmentname,'date'=>$date->toDateString(),'enddate'=>$end->toDateString(),'time'=>$settings['time'],'budgeted'=>$hours,'scope'=>$scope,'auditor_ids'=>array_values(array_unique($auditorIds)),'contact_ids'=>array_values(array_unique($contactIds)),'focus'=>mb_substr($focus,0,65435),'selected'=>$existing?false:true,'existing'=>$existing->aud_id??null,'history'=>$previous?($previous->aud_id.' · '.$previous->date):null,'notes'=>$notes];
   if(!$existing)$date=$this->nextSlot($date,(int)$settings['spacing'],$week);
  }
  return ['rows'=>$rows,'year'=>$year,'settings'=>$settings];
 }
 public function conflicts(array $rows,array $directories):array{
  $warnings=[];$checks=[];
  foreach($rows as $index=>$row){$emails=$directories['auditors']->whereIn('id',$row['auditor_ids'])->pluck('email')->all();$checks[]=['index'=>$index,'name'=>$row['department_name'],'from'=>$row['date'],'to'=>$row['enddate'],'emails'=>$emails];}
  foreach($checks as $i=>$first)foreach(array_slice($checks,$i+1) as $second)if($first['from']<=$second['to']&&$second['from']<=$first['to']&&array_intersect($first['emails'],$second['emails']))$warnings[]=$first['name'].' and '.$second['name'].' share an auditor on overlapping dates.';
  if($checks){$existing=DB::table('audit')->whereIn('status',['Planned','Accepted'])->where('date','<=',max(array_column($checks,'to')))->where('enddate','>=',min(array_column($checks,'from')));if(Schema::hasColumn('audit','archived'))$existing->where(function($q){$q->whereNull('archived')->orWhere('archived','!=','YES');});foreach($existing->get() as $record)foreach($checks as $check)if($check['from']<=$record->enddate&&$record->date<=$check['to']&&array_intersect($check['emails'],array_filter(array_map('trim',explode(',',(string)$record->email)))))$warnings[]=$check['name'].' overlaps '.$record->aud_id.' for an assigned auditor.';}
  return array_values(array_unique($warnings));
 }
}
