<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Answering progress is not a conformance or audit-quality score. */
class AuditChecklistProgress
{
 /** Recover only an unambiguous legacy snapshot belonging to this audit, checklist and execution. */
 public function snapshotKey($record){
  $key=$record->audit_checklist_id_year??null;
  if($key&&DB::table('audit_checklist_new_record_details')->where('audit_checklist_id_year',$key)->exists())return $key;
  foreach(['audit_id','checklist_id','audit_checklist_id'] as $column)if(!Schema::hasColumn('audit_checklist_new_record_details',$column))return $key;
  if(empty($record->audit_checklist_id))return $key;
  $headers=DB::table('audit_checklist_new_records')->where('audit_schedule_id',$record->audit_schedule_id)->where('checklist_id',$record->checklist_id)->where('audit_checklist_id',$record->audit_checklist_id)->count();if($headers!==1)return $key;
  $keys=DB::table('audit_checklist_new_record_details')->where('audit_id',$record->audit_schedule_id)->where('checklist_id',$record->checklist_id)->where('audit_checklist_id',$record->audit_checklist_id)->where('is_deleted',0)->whereNotNull('audit_checklist_id_year')->distinct()->pluck('audit_checklist_id_year')->filter()->values();
  if($keys->count()!==1)return $key;$candidate=$keys->first();if(DB::table('audit_checklist_new_records')->where('audit_checklist_id_year',$candidate)->where('id','!=',$record->id)->exists())return $key;return $candidate;
 }
 public function forRecord($record):array{
  if(!Schema::hasTable('audit_checklist_new_record_details'))return ['verified'=>false,'total'=>null,'answered'=>null,'percentage'=>null];
  $record=clone $record;$record->audit_checklist_id_year=$this->snapshotKey($record);
  if(empty($record->audit_checklist_id_year))return ['verified'=>true,'total'=>0,'answered'=>0,'percentage'=>0];
  $query=DB::table('audit_checklist_new_record_details')->where('audit_checklist_id_year',$record->audit_checklist_id_year)->where('is_deleted',0);$total=(clone $query)->count();$answered=(clone $query)->whereNotNull('conformance_id')->count();return ['verified'=>true,'total'=>$total,'answered'=>$answered,'percentage'=>$total?(int)round(100*$answered/$total):0];
 }
 public function forRecords($records):array{
  $result=[];$keys=[];$available=Schema::hasTable('audit_checklist_new_record_details');foreach($records as $record){$result[$record->id]=$available?['verified'=>true,'total'=>0,'answered'=>0,'percentage'=>0]:['verified'=>false,'total'=>null,'answered'=>null,'percentage'=>null];if(!empty($record->audit_checklist_id_year))$keys[]=$record->audit_checklist_id_year;}
  if(!$available)return $result;if(!$keys){foreach($records as $record)$result[$record->id]=$this->forRecord($record);return $result;}
  $counts=DB::table('audit_checklist_new_record_details')->whereIn('audit_checklist_id_year',array_unique($keys))->where('is_deleted',0)->select('audit_checklist_id_year')->selectRaw('COUNT(*) as total')->selectRaw('COUNT(conformance_id) as answered')->groupBy('audit_checklist_id_year')->get()->keyBy('audit_checklist_id_year');
  foreach($records as $record){if(empty($record->audit_checklist_id_year)){$result[$record->id]=$this->forRecord($record);continue;}$row=$counts[$record->audit_checklist_id_year]??null;$total=(int)($row->total??0);if(!$total){$recovered=$this->snapshotKey($record);if($recovered&&$recovered!==$record->audit_checklist_id_year){$copy=clone $record;$copy->audit_checklist_id_year=$recovered;$result[$record->id]=$this->forRecord($copy);continue;}}$answered=(int)($row->answered??0);$result[$record->id]=['verified'=>true,'total'=>$total,'answered'=>$answered,'percentage'=>$total?(int)round(100*$answered/$total):0];}return $result;
 }
 public function forSchedules($audits):array{
  $result=[];$pending=[];foreach($audits as $audit){$done=AuditPresentation::auditCompleted($audit);$result[$audit->id]=['percentage'=>$done?100:0,'answered'=>0,'total'=>0,'available'=>$done,'basis'=>$done?'Recorded audit completion':'Checklist checkpoints answered'];if(!$done)$pending[]=(int)$audit->id;}
  if(!$pending||!Schema::hasTable('audit_checklist_new_records')||!Schema::hasTable('audit_checklist_new_record_details'))return $result;
  $query=DB::table('audit_checklist_new_records')->whereIn('audit_schedule_id',$pending);if(Schema::hasColumn('audit_checklist_new_records','deleted_at'))$query->whereNull('deleted_at');$records=$query->get();$progress=$this->forRecords($records);
  $links=Schema::hasTable('audit_schedule_checklists')?DB::table('audit_schedule_checklists')->whereIn('audit_id',$pending)->get():collect();$templates=$records->pluck('checklist_id')->merge($links->pluck('checklist_id'))->filter()->unique()->values();
  $questions=$templates->isNotEmpty()&&Schema::hasTable('audit_checklist_points')?DB::table('audit_checklist_points')->whereIn('checklist_id',$templates)->select('checklist_id')->selectRaw('COUNT(*) as total')->groupBy('checklist_id')->pluck('total','checklist_id'):collect();
  $started=[];foreach($pending as $id)$result[$id]['available']=true;
  foreach($records as $record){$id=$record->audit_schedule_id;$entry=$progress[$record->id];$total=(int)($entry['total']??0);if(!$total)$total=(int)($questions[$record->checklist_id]??0);$result[$id]['total']+=$total;$result[$id]['answered']+=min($total,(int)($entry['answered']??0));$started[$id][(string)$record->checklist_id]=true;}
  foreach($links as $link)if(empty($started[$link->audit_id][(string)$link->checklist_id]))$result[$link->audit_id]['total']+=(int)($questions[$link->checklist_id]??0);
  foreach($pending as $id){$entry=$result[$id];$result[$id]['percentage']=$entry['total']?(int)floor(100*$entry['answered']/$entry['total']):0;}
  return $result;
 }
 public function readiness($auditId):array{
  if(!Schema::hasTable('audit_checklist_new_records'))return ['available'=>false,'total'=>0,'complete'=>0,'missing'=>[]];
  $query=DB::table('audit_checklist_new_records')->where('audit_schedule_id',$auditId);if(Schema::hasColumn('audit_checklist_new_records','deleted_at'))$query->whereNull('deleted_at');$rows=$query->get();$complete=0;$completedTemplates=[];
  foreach($rows as $row){$progress=$this->forRecord($row);$ok=$progress['verified']?($progress['total']>0&&$progress['answered']===$progress['total']):(is_numeric($row->completed_percentage)&&(float)$row->completed_percentage>=100&&($row->record_status??'Completed')==='Completed');if($ok){$complete++;if(isset($row->checklist_id))$completedTemplates[]=$row->checklist_id;}}
  $missing=[];if(Schema::hasTable('audit_schedule_checklists')){$required=DB::table('audit_schedule_checklists')->where('audit_id',$auditId)->pluck('checklist_id')->all();$missing=array_values(array_map('intval',array_diff($required,$completedTemplates)));}
  return ['available'=>true,'total'=>$rows->count(),'complete'=>$complete,'missing'=>$missing];
 }
}
