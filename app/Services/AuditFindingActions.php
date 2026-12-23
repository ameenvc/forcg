<?php
namespace App\Services;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
class AuditFindingActions
{
 private $registerReviewer=null;
 private $registerGates=null;
 private $registerArchive=null;
 public function forRegister():self{$copy=clone $this;$copy->registerReviewer=$this->reviewer();$copy->registerGates=[];foreach(['audit-responsibility-change','edit-audit','edit-all','delete-audit','delete-all'] as $gate)$copy->registerGates[$gate]=Gate::allows($gate);$copy->registerArchive=$this->mayArchive();return $copy;}
 private function gate($gate):bool{return $this->registerGates!==null?($this->registerGates[$gate]??false):Gate::allows($gate);}
 public function mayArchive():bool{
  if($this->registerArchive!==null)return $this->registerArchive;
  if(!Schema::hasColumn('issues','audit_archived_at'))return false;
  return Auth::guard('admin')->check()||($this->gate('edit-audit')&&Schema::hasTable('archiveprivileges')&&DB::table('archiveprivileges')->where('email',Auth::user()->email)->exists());
 }
 public function maySelect():bool{
  return Auth::guard('admin')->check()||$this->gate('edit-audit')||$this->mayArchive()||Gate::allows('select-register-records');
 }
 const IMPLEMENTATION=['Action Reviewed, OK','Action Approved','Actions Approved','Need More Action','Actions Completed'];
 const RESPONSE=['Approved','Awaiting actions','HOD Rejected','Action Reviewed, Not OK','Open',''];
 public function reviewer():bool{if($this->registerReviewer!==null)return $this->registerReviewer;if(Auth::guard('admin')->check())return true;foreach(['internalaudits','issuereviewers'] as $table)if(Schema::hasTable($table)&&DB::table($table)->where('email',Auth::user()->email)->exists())return true;return false;}
 public function owner($finding):bool{$person=Auth::user();$tokens=array_filter(array_map('trim',explode(',',(string)$finding->responsibility)));return in_array(strtolower($person->email),array_map('strtolower',$tokens),true)||(!Auth::guard('admin')->check()&&(bool)array_intersect($tokens,array_filter([(string)$person->id,(string)$person->employeeid])));}
 public function open($finding):bool{return $finding->category==='Internal Audit'&&$finding->status==='open'&&!in_array(strtolower((string)$finding->processstage),['closed','accomplished','closed after due'],true);}
 public function ready($finding):bool{return $this->open($finding)&&$finding->processstage==='Actions Completed'&&$finding->impl_status==='Completed-100%';}
 public function allows($finding,$task):bool{
  if($finding->category!=='Internal Audit')return false;
  if($task==='archive'||$task==='restore')return $this->mayArchive() && (($task==='restore') === !empty($finding->audit_archived_at));
  if(!empty($finding->audit_archived_at)&&$task!=='evidence')return false;
  $open=$this->open($finding);$owner=$this->owner($finding);$reviewer=$this->reviewer()&&!$owner;
  switch($task){case 'respond':return $open&&$owner&&in_array($finding->processstage??'',array_merge(self::RESPONSE,self::IMPLEMENTATION),true);case 'progress':return $open&&$owner&&in_array($finding->processstage,self::IMPLEMENTATION,true);case 'review':return $open&&$reviewer&&$finding->processstage==='Actions Proposed';case 'hod':return $open&&!$owner&&!Auth::guard('admin')->check()&&(int)$finding->hod_user===(int)Auth::id()&&$finding->processstage==='HOD Review awaiting';case 'closure':return $reviewer&&$this->ready($finding);case 'evidence':return $open&&($owner||$this->reviewer());case 'assign':return $open&&$this->reviewer()&&(Auth::guard('admin')->check()||$this->gate('audit-responsibility-change'));case 'edit':return Auth::guard('admin')->check()||$this->gate('edit-audit');case 'reopen':return $reviewer&&(in_array($finding->status,['closed','closed after due'],true)||in_array(strtolower((string)$finding->processstage),['closed','accomplished','closed after due'],true));case 'delete':return Auth::guard('admin')->check()&&$open&&in_array($finding->processstage??'',self::RESPONSE,true)&&(Auth::guard('admin')->check()||$this->gate('delete-audit')||$this->gate('delete-all'))&&!$this->retained($finding);}return false;
 }
 private function retained($finding):bool{
  if(($finding->reviewed_by_date??null)||($finding->hod_reviewed_by_date??null)||($finding->closed??null))return true;
  $tasks=['review','hod','closure','edit','progress'];
  if(Schema::hasTable('module_workflow_events')&&DB::table('module_workflow_events')->where('module','audit')->where('record_id',$finding->id)->whereIn('action',array_map(function($task){return 'ncr_'.$task;},$tasks))->exists())return true;
  if(Schema::hasTable('viewactivity'))foreach($tasks as $task){$prefix=str_replace(['!','%','_'],['!!','!%','!_'],'NCR '.$task.' · '.$finding->issueid.' · ');if(DB::table('viewactivity')->whereRaw("activity LIKE ? ESCAPE '!'",[$prefix.'%'])->exists())return true;}
  return false;
 }
 public function reviewUnavailableReason($finding):string{
  if($this->allows($finding,'review'))return '';
  if(!$this->open($finding))return 'This NCR is not open for review.';
  if($finding->processstage!=='Actions Proposed')return 'The responsible people must submit the action plan before it can be reviewed.';
  if($this->owner($finding))return 'You are responsible for this NCR. Another authorized reviewer must review the action plan.';
  return 'An audit coordinator or configured issue reviewer must review this action plan. Your account does not have that review role.';
 }
 public function authorize($finding,$task):void{app(AuditModuleAccess::class)->enabled();abort_unless($finding->category==='Internal Audit',404);abort_unless($this->allows($finding,$task),403,'This action is not available for your role or the current NCR stage. Reload the finding for its next step.');}
 public function menu($finding):array{$labels=['closure'=>'Verify effectiveness & closure','progress'=>'Update implementation progress','review'=>'Review action plan','hod'=>'Review as department head','respond'=>in_array($finding->processstage,self::IMPLEMENTATION,true)?'Revise response & resubmit':'Record response','assign'=>'Change responsible people','edit'=>'Edit finding','archive'=>'Archive finding','restore'=>'Restore finding','reopen'=>'Reopen NCR'];$menu=[];foreach($labels as $task=>$label)if($this->allows($finding,$task))$menu[$task]=['label'=>$label,'url'=>route('audit.finding.task',['id'=>$finding->id,'finding_task'=>$task])];return $menu;}
}
