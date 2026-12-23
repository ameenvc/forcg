<?php
namespace App\Services;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class ModuleWorkflowAccess
{
 private function tokens($raw){return array_values(array_filter(array_map('trim',explode(',',(string)$raw)),function($v){return $v!=='';}));}
 private function matches($raw){$u=Auth::user();if(!$u)return false;$tokens=$this->tokens($raw);if(count(array_intersect($tokens,array_filter([(string)$u->id,(string)$u->email,(string)$u->employeeid])))>0)return true;return !empty($u->name)&&in_array($u->name,$tokens,true)&&DB::table('users')->where('name',$u->name)->count()===1;}
 public function permission($key){return Auth::guard('admin')->check()||(Schema::hasTable('user_gates')&&Gate::allows($key));}
 private function role($key){return Schema::hasTable('user_gates')&&DB::table('user_gates')->where('users_id',Auth::id())->where('key',$key)->exists();}
 private function matchesObjectiveReviewer($raw): bool{
  $user=Auth::user();
  if(!$user)return false;
  $tokens=array_map('strtolower',$this->tokens($raw));
  $aliases=array_filter(array_map(fn ($value)=>strtolower(trim((string)$value)),[$user->id,$user->email,$user->employeeid]));
  if(array_intersect($tokens,$aliases))return true;
  $name=strtolower(trim((string)$user->name));
  return $name!==''&&in_array($name,$tokens,true)&&DB::table('users')->whereRaw('LOWER(TRIM(name)) = ?',[$name])->count()===1;
 }

 public function objectiveDirectReview($record): bool{
  return !Auth::guard('admin')->check()&&$this->role('objective-reviewer')
   &&$this->matchesObjectiveReviewer($record->reviewers??'')
   &&!$this->matchesObjectiveReviewer($record->new_reviewedby??'')&&!$this->matchesObjectiveReviewer($record->reviewed_by??'');
 }

 public function objectivePersonalWork(string $today): callable
 {
  $isUser = Auth::check() && !Auth::guard('admin')->check();
  $canReview = $isUser && $this->role('objective-reviewer');
  $canApprove = $isUser && $this->role('objective-approver');

  return function ($record, array $cycle, ?string $due) use ($isUser, $canReview, $canApprove, $today) {
   if (!$isUser || ($cycle['lifecycle'] ?? 'open') !== 'open'
       || ($record->closetype ?? '') === 'Closed' || $record->status === 'Closed') return [];

   $owned = $this->matches($record->responsibility ?? '');
   $review = $canReview && in_array($record->status, ['Review Pending', 'Resubmit'], true)
       && $this->matchesObjectiveReviewer($record->reviewers ?? '')
       && !$this->matchesObjectiveReviewer($record->new_reviewedby ?? '')
       && !$this->matchesObjectiveReviewer($record->reviewed_by ?? '');
   $approval = $canApprove && $record->status === 'Reviewed' && $this->matches($record->approver ?? '');

   return array_keys(array_filter([
    'my-overdue' => $owned && $due && $due < $today,
    'my-review' => $review,
    'my-approval' => $approval,
    'my-open' => $owned || $review || $approval,
   ]));
  };
 }

 public function objectiveReviewOnBehalf(): bool{
  return Schema::hasTable('module_workflow_events')
   &&(Auth::guard('admin')->check()||($this->role('objective-reviewer')
   &&($this->permission('objective-all-pages')||$this->permission('enable-all')||$this->permission('change-objective-reviewer-approver'))));
 }

 public function objective($r,$action): bool{
  $admin=Auth::guard('admin')->check();
  $status=trim((string)($r->status??''));
  $inactive=($r->closetype??'')==='Closed'||($r->objective_lifecycle??'')==='archived'
   ||in_array($status,['Closed','Achieved','Not Achieved'],true);
  if($inactive&&in_array($action,['edit','review','approve','reject','assign','responsibility','report','resubmit'],true))return false;
  if($action==='report'&&$status!=='Approved')return false;
  if($action==='resubmit'&&!in_array($status,['Rejected','Resubmit'],true))return false;
  if(in_array($action,['review','approve','reject'],true)){
   $reviewStage=in_array($status,['Review Pending','Resubmit'],true);
   $directReview=$reviewStage&&$this->objectiveDirectReview($r);
   $canReview=$directReview||($reviewStage&&$this->objectiveReviewOnBehalf());
   $canApprove=$status==='Reviewed'&&($admin||($this->matches($r->approver??'')&&$this->role('objective-approver')));
   return $action==='review'?$canReview:($action==='approve'?$canApprove:$directReview||$canApprove);
  }
  if($admin)return true;
  $creator=$this->matches($r->new_postedby??'')||$this->matches($r->postedby??'');
  $responsible=$this->matches($r->responsibility??'');
  if($action==='assign')return $this->permission('change-objective-reviewer-approver');
  if($action==='responsibility')return $this->permission('objective-change-responsible-person')||$this->permission('edit-objective');
  if($action==='delete')return $this->permission('delete-objective');
  if($action==='report')return ($responsible||$creator||$this->permission('edit-objective'));
  if($action==='resubmit')return ($creator||$this->permission('edit-objective'))&&in_array($status,['Rejected','Resubmit'],true);
  return ($creator||$this->permission('edit-objective'))&&$status!=='Closed';
 }
 public function risk($r,$action): bool{
  if(Auth::guard('admin')->check())return true;
  $reviewer=$this->matches($r->riskreviewer_id??'');
  if(empty($r->riskreviewer_id)&&Schema::hasTable('riskreviewers'))$reviewer=DB::table('riskreviewers')->where('email',Auth::user()->email)->exists();
  if($action==='review')return $reviewer||$this->permission('edit-risk');
  if($action==='delete')return $this->permission('delete-risk');
  if($action==='assign')return $this->permission('risk-change-riskowner')||$this->permission('edit-risk');
  return $reviewer||$this->matches($r->risk_owner??'')||$this->matches($r->postedby??'')||$this->permission('edit-risk');
 }
 public function mitigation($r,$action): bool{
  if(Auth::guard('admin')->check())return true;
  $risk=DB::table('risks')->where('Rid',$r->risk_id)->first();
  if($action==='close')return $risk&&$this->risk($risk,'review')&&(int)($r->progress??0)===100;
  return $this->matches($r->owner??'')||$this->matches($r->created_by??'')||($risk&&$this->risk($risk,'review'));
 }
}
