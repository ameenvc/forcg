<?php
namespace App\Http\Controllers;
use App\Services\AuditModuleAccess;
use App\Services\ModuleRecordVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/** Legacy GET action URLs now review a form; business changes require POST and a current token. */
class AuditWorkflowController extends Controller
{
 const LABELS=\App\Services\AuditWorkflowGuide::ACTION_LABELS;
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);}
 private function access(){ $access=app(AuditModuleAccess::class);$access->enabled();return $access; }
 private function operation($request){$operation=$request->route('operation');abort_unless(isset(self::LABELS[$operation]),404);return $operation;}
 private function table($operation){return $operation==='delete_auditor'?'auditors':($operation==='delete_certificate'?'multiple':($this->finding($operation)?'issues':'audit'));}
 private function key($operation){return $operation==='delete_certificate'?'Sno':'id';}
 private function finding($operation){return strpos($operation,'progress')===0||$operation==='delete_finding';}
 private function id($request){$value=$request->route('id')??$request->input('val')??$request->input('id');abort_unless(ctype_digit((string)$value)&&(int)$value>0,422,'Choose a valid record.');return (int)$value;}
 private function assigned($record):bool{$user=Auth::user();$tokens=array_filter(array_map('trim',explode(',',(string)($record->responsibility??''))));return count(array_intersect($tokens,array_filter([(string)$user->email,(string)$user->id,(string)($user->employeeid??'')])) )>0;}
 private function allowed($record,$operation):void{
  $access=$this->access();$admin=Auth::guard('admin')->check();$email=Auth::user()->email;
  if(in_array($operation,['delete_auditor','delete_certificate'])){abort_unless($access->schedule()&&($admin||Gate::allows('delete-audit')||Gate::allows('delete-all')),403,'Only audit program coordinators can change the auditor roster.');return;}
  if($this->finding($operation)){app(\App\Services\AuditFindingActions::class)->authorize($record,$operation==='delete_finding'?'delete':'progress');return;}
  abort_if(($record->archived??'NO')==='YES',409,'Archived audits cannot be changed.');
  if(in_array($operation,['accept','request_changes'])){
   $auditee=false;if(!empty($record->contact))$auditee=in_array(Auth::user()->name,array_map('trim',explode(',',$record->contact)),true)&&\App\User::where('name',Auth::user()->name)->count()===1;
   abort_unless($admin||$record->hod===$email||$auditee,403,'Only the department head or assigned auditees can review this schedule.');abort_unless($record->status===\App\Services\AuditWorkflowGuide::expectedStatus($operation),409,'This audit is no longer awaiting acceptance.');
  }elseif(in_array($operation,['complete','reschedule'])){
   abort_unless($admin||app(\App\Services\AuditAssignment::class)->matches($record),403,'Only assigned auditors can perform this action.');abort_unless($record->status===\App\Services\AuditWorkflowGuide::expectedStatus($operation),409,'The audit must be accepted first.');
  }elseif($operation==='close'){
   abort_unless($access->schedule(),403,'Audit program coordinators perform final closure.');abort_unless($record->status===\App\Services\AuditWorkflowGuide::expectedStatus($operation),409,'Complete the audit before final closure.');
  }else{
   $privilege=Schema::hasTable('archiveprivileges')&&DB::table('archiveprivileges')->where('email',$email)->exists();abort_unless($admin||$privilege||($access->schedule()&&in_array($record->status,['Planned','Rejected'],true)),403,'You do not have permission to archive this audit.');abort_if(($record->archived??'NO')==='YES',409,'This audit is already archived.');
  }
 }
 public function availableActions($record):array{
  $actions=[];foreach(['accept','request_changes','complete','reschedule','close','archive'] as $operation){try{$this->allowed($record,$operation);if($operation==='close')$this->closeEvidence($record);$actions[$operation]=self::LABELS[$operation];}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){}}
  return $actions;
 }
 public function confirm(Request $request){$operation=$this->operation($request);if(strpos($operation,'progress')===0)return app(AuditFindingWorkflowController::class)->form($request);$record=DB::table($this->table($operation))->where($this->key($operation),$this->id($request))->first();abort_unless($record,404);$this->allowed($record,$operation);$model=DB::table('modenadisable')->first();return response()->view('user.audit.workflow-form',compact('record','operation','model'))->header('Cache-Control','private, no-store');}
 private function completeEvidence($record):void{
  $readiness=app(\App\Services\AuditChecklistProgress::class)->readiness($record->id);
  abort_unless($readiness['available']&&$readiness['total']&&$readiness['total']===$readiness['complete']&&!$readiness['missing'],409,\App\Services\AuditWorkflowGuide::COMPLETION_RULE);
 }
 private function closeEvidence($record):void{
  abort_unless(Schema::hasTable('issues')&&Schema::hasColumn('issues','auditid')&&Schema::hasColumn('issues','processstage'),409,'Finding status cannot be verified. Open the findings register before closing.');$open=DB::table('issues')->where('auditid',$record->id);if(Schema::hasColumn('issues','category'))$open->where('category','Internal Audit');if(Schema::hasColumn('issues','deleted_at'))$open->whereNull('deleted_at');$open->where(function($q){$q->whereNull('processstage')->orWhereRaw("LOWER(TRIM(processstage)) NOT IN ('closed','accomplished','closed after due')");if(Schema::hasColumn('issues','status'))$q->orWhereNull('status')->orWhereNotIn('status',['closed','closed after due']);});abort_if($open->exists(),409,\App\Services\AuditWorkflowGuide::CLOSURE_RULE);
 }
 public function execute(Request $request){
  $operation=$this->operation($request);if(strpos($operation,'progress')===0)return app(AuditFindingWorkflowController::class)->save($request);$id=$this->id($request);
  // SQL TIME values include seconds; audit schedules use minute precision.
  $time=$request->input('time');if($operation==='reschedule'&&is_string($time)&&preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/D',$time))$request->merge(['time'=>substr($time,0,5)]);
  $input=$request->validate(['_record_version'=>'required|string|size:64','reason'=>($operation==='request_changes'?'required':'nullable').'|string|max:4000','date'=>($operation==='reschedule'?'required':'nullable').'|date_format:Y-m-d','enddate'=>($operation==='reschedule'?'required':'nullable').'|date_format:Y-m-d|after_or_equal:date','time'=>($operation==='reschedule'?'required':'nullable').'|date_format:H:i'],['time.date_format'=>'Choose a valid start time using the time picker.']);
  DB::transaction(function()use($request,$operation,$id,$input){$table=$this->table($operation);$record=DB::table($table)->where($this->key($operation),$id)->lockForUpdate()->first();abort_unless($record,404);$this->allowed($record,$operation);abort_unless(hash_equals(app(ModuleRecordVersion::class)->token($record),$input['_record_version']),409,'This record changed. Reload the form before continuing.');
   if($operation==='complete')$this->completeEvidence($record);if($operation==='close')$this->closeEvidence($record);
   $changes=[];if($operation==='accept')$changes['status']='Accepted';if($operation==='request_changes')$changes=['status'=>'Rejected','reason'=>$input['reason']];if($operation==='complete')$changes=['status'=>'Completed','completed'=>'YES'];if($operation==='close')$changes=['status'=>'Permanently closed','completed'=>'YES'];
   if(in_array($operation,['archive','delete'])){abort_unless(Schema::hasColumn('audit','archived'),503,'Audit archive storage needs setup.');$changes=['archived'=>'YES'];}
   if($operation==='reschedule')$changes=['date'=>$input['date'],'enddate'=>$input['enddate'],'time'=>$input['time'],'year'=>\Carbon\Carbon::parse($input['date'])->year,'quarter'=>'Q'.\Carbon\Carbon::parse($input['enddate'])->quarter,'status'=>'Planned'];
   if(strpos($operation,'progress')===0){$progress=(int)substr($operation,8);$changes['impl_status']=[100=>'Completed-100%',50=>'Partially Completed-50%',25=>'Progress-25%',0=>'Not Started-0%'][$progress];if($progress===100)$changes['processstage']='Actions Completed';elseif(($record->processstage??'')==='Actions Completed')$changes['processstage']='Actions Proposed';}
   if(Schema::hasColumn($table,'updated_at'))$changes['updated_at']=now();if(in_array($operation,['delete_finding','delete_auditor','delete_certificate'])){if($operation==='delete_auditor'&&Schema::hasTable('multiple'))DB::table('multiple')->where('id',$id)->delete();DB::table($table)->where($this->key($operation),$id)->delete();}else DB::table($table)->where('id',$id)->update($changes);
   if(Schema::hasTable('viewactivity'))DB::table('viewactivity')->insert(['name'=>Auth::user()->name,'email'=>Auth::user()->email,'date'=>now()->toDateString(),'time'=>now()->format('H:i:s'),'activity'=>self::LABELS[$operation].' · '.($record->aud_id??$record->issueid??$record->auditorsname??$id),'type'=>Auth::guard('admin')->check()?'admin':'user','created_at'=>now(),'updated_at'=>now()]);
  });
  $destination=in_array($operation,['delete_auditor','delete_certificate'])?route('internalaudit.auditorslist'):($this->finding($operation)?route('action.viewlist'):(in_array($operation,['archive','delete'])?route('audit.workspace'):route('audit.record',$id)));return redirect($destination)->with('msg',self::LABELS[$operation].' saved.');
 }
}
