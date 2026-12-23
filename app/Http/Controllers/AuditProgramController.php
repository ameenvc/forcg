<?php
namespace App\Http\Controllers;
use App\Services\AuditModuleAccess;
use App\Services\AuditProgramPlanner;
use App\Services\AuditScheduleValidator;
use App\Services\AuditScheduleWriter;
use App\Services\ModuleMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class AuditProgramController extends Controller
{
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);}
 private function access(){ $access=app(AuditModuleAccess::class);$access->enabled();abort_unless($access->schedule(),403); }
 private function page($plan=null){$this->access();$directories=app(AuditProgramPlanner::class)->directories();$model=DB::table('modenadisable')->first();return response()->view('user.audit.program',array_merge($directories,compact('model','plan')))->header('Cache-Control','private, no-store');}
 public function create(){
  $this->access();$rows=old('rows');if(!is_array($rows)||count($rows)>200||(int)old('expected_rows',count($rows))!==count($rows))return $this->page();
  $directories=app(AuditProgramPlanner::class)->directories();$departments=$directories['departments']->keyBy('id');$restored=[];
  foreach(array_values($rows) as $row){$department=$departments[$row['department']??0]??null;if(!$department)continue;$existing=app(AuditProgramPlanner::class)->existing($department->id,old('plan_year',now()->year));$restored[]=array_merge(['date'=>'','enddate'=>'','time'=>'09:00','budgeted'=>4,'scope'=>[],'auditor_ids'=>[],'contact_ids'=>[],'focus'=>'','selected'=>false],$row,['department_name'=>$department->departmentname,'existing'=>$existing->aud_id??null,'history'=>null,'notes'=>['Restored your unsaved plan. Review the highlighted fields.']]);}
  return $this->page(['rows'=>$restored,'year'=>old('plan_year',now()->year),'settings'=>[],'conflicts'=>[]]);
 }
 public function preview(Request $request){
  $this->access();$settings=$request->validate(['start_date'=>'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9998-12-31','spacing'=>'required|integer|min:1|max:90','working_week'=>'required|in:calendar,sun_thu,mon_fri','time'=>'required|date_format:H:i','budgeted'=>'nullable|numeric|gt:0|max:10000','scope'=>'nullable|array|max:30','scope.*'=>'required|string|distinct|exists:standards,name','auditor_ids'=>'nullable|array|max:30','auditor_ids.*'=>'required|integer|distinct|exists:auditors,id']);
  app(\App\Services\StandardsRegister::class)->validateNames($settings['scope']??[]);
  $planner=app(AuditProgramPlanner::class);$directories=$planner->directories();$plan=$planner->prepare($settings,$directories);$selected=array_values(array_filter($plan['rows'],function($row){return $row['selected'];}));$plan['conflicts']=$planner->conflicts($selected,$directories);return $this->page($plan);
 }
 public function store(Request $request){
  $this->access();$input=$request->validate(['_submission_token'=>'required|uuid','plan_year'=>'required|integer|between:1900,9998','expected_rows'=>'required|integer|min:1|max:200','reviewed'=>'required|accepted','rows'=>'required|array|min:1|max:200','rows.*.department'=>'required|integer|distinct|exists:departments,id','rows.*.selected'=>'nullable|boolean']);
  if(count($input['rows'])!==(int)$input['expected_rows'])throw ValidationException::withMessages(['rows'=>'The server did not receive the complete plan. Nothing was created. Reduce the batch size or ask your administrator to increase max_input_vars.']);
  $selected=[];foreach(array_values($input['rows']) as $index=>$row){if(empty($row['selected']))continue;$raw=$request->input('rows.'.$index,[]);if(($raw['_complete']??null)!=='1')throw ValidationException::withMessages(['rows.'.$index=>'This department row was not fully received. Nothing was created.']);
   $raw['_submission_token']=$input['_submission_token'];try{$validated=app(AuditScheduleValidator::class)->validate(Request::create('/','POST',$raw));}catch(ValidationException $e){$errors=[];foreach($e->errors() as $field=>$messages)$errors['rows.'.$index.'.'.$field]=$messages;throw ValidationException::withMessages($errors);}
   $data=$validated[0];if((int)substr($data['date'],0,4)!==(int)$input['plan_year']||(int)substr($data['enddate'],0,4)!==(int)$input['plan_year'])throw ValidationException::withMessages(['rows.'.$index.'.date'=>'Keep every schedule in the selected planning year.']);$selected[]=$validated;
  }
  if(!$selected)throw ValidationException::withMessages(['rows'=>'Select at least one department to schedule.']);
  usort($selected,function($a,$b){return $a[0]['department']<=>$b[0]['department'];});$key=hash('sha256','audit.program:'.(Auth::guard('admin')->check()?'admin:'.Auth::guard('admin')->id():'user:'.Auth::id()).':'.$input['_submission_token']);$fingerprint=hash('sha256',json_encode([$input['plan_year'],$selected]));
  $result=DB::transaction(function()use($selected,$input,$key,$fingerprint){
   DB::table('modenadisable')->lockForUpdate()->first();$this->access();
   if(Schema::hasTable('module_write_requests')){$saved=DB::table('module_write_requests')->where('request_key',$key)->first();if($saved){abort_unless(hash_equals($saved->fingerprint,$fingerprint),409,'This plan submission was already used with different details. Prepare a new plan.');return ['records'=>[],'skipped'=>0,'replayed'=>true];}}
   $records=[];$skipped=0;foreach($selected as $item){[$data,$contacts,$department]=$item;$record=app(AuditScheduleWriter::class)->create($data+['status'=>'Planned','planned'=>'YES','created_at'=>now(),'updated_at'=>now()],[],true);if(!$record){$skipped++;continue;}$records[]=[$record,$contacts,$department];}
   if(Schema::hasTable('module_write_requests'))DB::table('module_write_requests')->insert(['request_key'=>$key,'fingerprint'=>$fingerprint,'redirect_url'=>route('audit.workspace',['year'=>$input['plan_year']]),'created_at'=>now(),'updated_at'=>now()]);
   if($records&&Schema::hasTable('viewactivity'))DB::table('viewactivity')->insert(['name'=>Auth::user()->name,'email'=>Auth::user()->email,'date'=>now()->toDateString(),'time'=>now()->format('H:i:s'),'activity'=>'Scheduled '.count($records).' department audits for '.$input['plan_year'],'type'=>Auth::guard('admin')->check()?'admin':'user','created_at'=>now(),'updated_at'=>now()]);
   return compact('records','skipped');
  });
  foreach($result['records'] as $item){[$record,$contacts,$department]=$item;$maildata=(array)$record;$maildata['department']=$department;$maildata['app_url']=rtrim(config('app.url'),'/').'/';$maildata['company']=config('app.name');if(filter_var($record->hod,FILTER_VALIDATE_EMAIL))ModuleMailer::send([$record->hod],new \App\Mail\Addinternalaudit($maildata),'auditmanagement');ModuleMailer::send(array_unique(array_merge(explode(',',$record->email),$contacts)),new \App\Mail\Auditschedule($maildata),'auditmanagement');}
  return redirect()->route('audit.workspace',['year'=>$input['plan_year']])->with('msg',!empty($result['replayed'])?'This audit plan was already saved. No duplicates were created.':count($result['records']).' audit schedules created. '.$result['skipped'].' departments already scheduled in this year were skipped.');
 }
}
