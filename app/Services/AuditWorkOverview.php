<?php
namespace App\Services;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/** Batch checklist summaries; all mutations still use the existing execution gates. */
class AuditWorkOverview
{
 public function assigned($query){return app(AuditAssignment::class)->scope($query);}
 public function summaries($audits):array{
  $ids=[];foreach($audits as $audit)$ids[]=$audit->id;if(!$ids)return [];
  $records=collect();if(Schema::hasTable('audit_checklist_new_records')){$query=DB::table('audit_checklist_new_records')->whereIn('audit_schedule_id',$ids);if(Schema::hasColumn('audit_checklist_new_records','deleted_at'))$query->whereNull('deleted_at');$records=$query->orderByDesc('updated_at')->orderByDesc('id')->get();}
  $progress=app(AuditChecklistProgress::class)->forRecords($records);
  $links=Schema::hasTable('audit_schedule_checklists')?DB::table('audit_schedule_checklists')->whereIn('audit_id',$ids)->get():collect();$out=[];
  $templateIds=$links->pluck('checklist_id')->merge($records->pluck('checklist_id'))->filter()->unique();$templates=Schema::hasTable('audit_checklist')&&Schema::hasTable('audit_checklist_points')?\App\AuditChecklist::whereIn('id',$templateIds)->withCount('questions')->get()->keyBy('id'):collect();
  $editable=Auth::guard('admin')->check()||Gate::allows('audit-checklist-records-edit');
  foreach($audits as $audit){$rows=$records->where('audit_schedule_id',$audit->id);$required=$links->where('audit_id',$audit->id)->pluck('checklist_id')->merge($rows->pluck('checklist_id'))->unique();$complete=[];$incompleteTemplates=[];$pending=null;
   foreach($rows as $row){$p=$progress[$row->id];if($p['verified']&&$p['total']&&$p['total']===$p['answered'])$complete[]=$row->checklist_id;else{$incompleteTemplates[]=$row->checklist_id;if(!$pending||(!$progress[$pending->id]['total']&&$p['verified']&&$p['total']))$pending=$row;}}
   $complete=array_diff($complete,$incompleteTemplates);$finished=$required->count()>0&&!$pending&&!array_diff($required->all(),$complete);$recorded=AuditPresentation::auditCompleted($audit);$active=($audit->archived??'NO')!=='YES';$canRecord=$editable&&$active&&$audit->status==='Accepted';
   $canSubmit=Auth::guard('admin')->check()||app(AuditAssignment::class)->matches($audit);
   $label='View schedule';if($recorded||!$active)$label='View results';elseif($canRecord)$label=$finished?($canSubmit?'Review & submit':'Review answers'):'Fill checklist';elseif($audit->status==='Accepted')$label='View checklists';
   $needsBegin=$canRecord&&!$finished&&(!$pending||!$progress[$pending->id]['verified']||!$progress[$pending->id]['total']);$startable=$required->contains(function($id)use($templates,$rows,$progress){$template=$templates->get($id);if(!$template||$template->is_deleted||$template->delete_status==='yes'||!$template->questions_count)return false;$existing=$rows->where('checklist_id',$id);return $existing->isEmpty()||$existing->contains(function($row)use($progress){return !$progress[$row->id]['total'];});});$blocked=$needsBegin&&!$startable;if($blocked)$label='Open checklists';$blockedReason=$required->isEmpty()?'No checklist linked.':($rows->isNotEmpty()?'Saved checkpoint records need recovery.':'Checklist is not ready for answer entry.');if($blocked&&$rows->isEmpty()&&$required->count()===1){$template=$templates->get($required->first());if(!$template)$blockedReason='Linked checklist is unavailable.';elseif(!$template->questions_count)$blockedReason='No checkpoint questions added.';}
   $out[$audit->id]=['linked'=>$required->count(),'completed'=>count(array_intersect($required->all(),array_unique($complete))),'records'=>$rows->count(),'ready'=>$finished,'resume'=>$pending&&$progress[$pending->id]['verified']&&$progress[$pending->id]['total']?$pending->id:null,'begin'=>$needsBegin&&$startable,'blocked'=>$blocked,'blocked_reason'=>$blockedReason,'label'=>$label,'can_record'=>$canRecord,'url'=>route('audit.record',$audit->id)];
  }return $out;
 }
 public function usageCounts(array $ids):array{
  $used=[];
  if(Schema::hasTable('audit_schedule_checklists'))foreach(DB::table('audit_schedule_checklists')->whereIn('checklist_id',$ids)->get() as $row)$used[$row->checklist_id][$row->audit_id]=true;
  if(Schema::hasTable('audit_checklist_new_records')){$q=DB::table('audit_checklist_new_records')->whereIn('checklist_id',$ids);if(Schema::hasColumn('audit_checklist_new_records','deleted_at'))$q->whereNull('deleted_at');foreach($q->get(['checklist_id','audit_schedule_id']) as $row)$used[$row->checklist_id][$row->audit_schedule_id]=true;}
  return array_map('count',$used);
 }
 public function usedAudits($checklistId){
  $records=DB::table('audit_checklist_new_records')->where('checklist_id',$checklistId);if(Schema::hasColumn('audit_checklist_new_records','deleted_at'))$records->whereNull('deleted_at');$query=DB::table('audit')->leftJoin('departments','departments.id','=','audit.department')->select('audit.*','departments.departmentname')->where(function($q)use($checklistId,$records){$q->whereIn('audit.id',(clone $records)->select('audit_schedule_id'));if(Schema::hasTable('audit_schedule_checklists'))$q->orWhereIn('audit.id',DB::table('audit_schedule_checklists')->where('checklist_id',$checklistId)->select('audit_id'));});
  if(!app(AuditModuleAccess::class)->browse())$this->assigned($query);
  return $query->orderByDesc('audit.date')->limit(25)->get();
 }
 public function details($auditId):array{
  if(!Schema::hasTable('audit_checklist_new_records')||!Schema::hasTable('audit_checklist'))return [];
  $q=DB::table('audit_checklist_new_records')->where('audit_schedule_id',$auditId);if(Schema::hasColumn('audit_checklist_new_records','deleted_at'))$q->whereNull('deleted_at');$records=$q->orderByDesc('updated_at')->get();$progress=app(AuditChecklistProgress::class)->forRecords($records);$ids=$records->pluck('checklist_id');if(Schema::hasTable('audit_schedule_checklists'))$ids=$ids->merge(DB::table('audit_schedule_checklists')->where('audit_id',$auditId)->pluck('checklist_id'));$names=DB::table('audit_checklist')->whereIn('id',$ids->unique())->pluck('checklist_name','id');$rows=[];
  foreach($ids->unique() as $id){$executions=$records->where('checklist_id',$id);if($executions->isEmpty())$rows[]=['name'=>$names[$id]??'Template unavailable','checklist_id'=>$id,'record'=>null,'progress'=>null];foreach($executions as $execution)$rows[]=['name'=>$names[$id]??'Template unavailable','checklist_id'=>$id,'record'=>$execution,'progress'=>$progress[$execution->id]];}
  return $rows;
 }

}
