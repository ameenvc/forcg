<?php
namespace App\Services;
use App\Issue;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Recorded identities and dates shared by the screen, PDF and Word reports. */
class AuditFindingRecord
{
 public function person($reference,bool $userId=false):string{
  if($reference===null||trim((string)$reference)==='')return 'Not recorded';
  $query=User::withTrashed();$query->where($userId?'id':(filter_var($reference,FILTER_VALIDATE_EMAIL)?'email':'employeeid'),$reference);$people=$query->get();
  return $people->count()===1?$people->first()->name:'User reference '.$reference;
 }
 public function reviews($finding):array{
  $date=function($field)use($finding){return AuditPresentation::date($finding->getRawOriginal($field),true);};
  $rows=[['Reported by',$this->person($finding->postedby),$date('created_at'),'Finding recorded'],['Finding authorized by',$this->person($finding->approvedby),'Not recorded','Authorization date is not stored separately'],['Department-head reviewer',$this->person($finding->hod_user,true),$date('hod_reviewed_by_date'),$finding->hod_reviewed_by_date?'Head review recorded':($finding->is_need_auditee_verify?'Awaiting required head review':'Not required / not recorded')],['Action-plan reviewer',$this->person($finding->reviewedby),$date('reviewed_by_date'),$finding->reviewed_by_date?'Action-plan review recorded':'Not recorded']];
  if(!$finding->reviewedby&&$finding->reviewed_by_date){$review=$this->actorHistory($finding,'review');if($review)$rows[3][1]=$review['name'];}
  $implementation=$this->actorHistory($finding,'progress');$rows[]=['Latest owner implementation update',$implementation['name']??'Not recorded',$implementation?AuditPresentation::date($implementation['date'],true):'Not recorded',$implementation['progress']??'Not recorded'];
  $closureName=$this->person($finding->closedby);if(!$finding->closedby&&$finding->closed){$closure=$this->actorHistory($finding,'closure');if($closure)$closureName=$closure['name'];}
  $rows[]=['Closure reviewer',$closureName,$date('closed'),in_array($finding->status,['closed','closed after due'],true)?'Closed':'Not closed'];
  return $rows;
 }
 private function actorHistory($finding,$task):?array{
  if(Schema::hasTable('module_workflow_events')){$event=DB::table('module_workflow_events')->where('module','audit')->where('record_id',$finding->id)->where('action','ncr_'.$task)->orderByDesc('id')->first();if($event){$changes=json_decode($event->changes,true)?:[];$name=$event->actor_type==='user'?$this->person($event->actor_id,true):'Administrator';if($event->actor_type==='admin'&&Schema::hasTable('admins'))$name=DB::table('admins')->where('id',$event->actor_id)->value('name')?:'Administrator';return ['name'=>$name,'date'=>$event->created_at,'progress'=>$changes['impl_status']['after']??'Implementation update recorded'];}}
  if(Schema::hasTable('viewactivity')&&Issue::where('category','Internal Audit')->where('issueid',$finding->issueid)->count()===1){$prefix='NCR '.$task.' · '.$finding->issueid.' · ';$prefix=str_replace(['!','%','_'],['!!','!%','!_'],$prefix);$event=DB::table('viewactivity')->whereRaw("activity LIKE ? ESCAPE '!'",[$prefix.'%'])->orderByDesc('id')->first();if($event)return ['name'=>$event->name?:'Not recorded','date'=>$event->created_at,'progress'=>'Implementation update recorded'];}
  return null;
 }
 public function sections($finding):array{
  $owners=array_filter(array_map('trim',explode(',',(string)$finding->responsibility)));$names=User::whereIn('email',$owners)->pluck('name','email');
  $sections=[['title'=>'Finding & objective evidence','text'=>$finding->observation?:'Not recorded'],['title'=>'Responsible people','text'=>implode(', ',array_map(function($email)use($names){return $names[$email]??$email;},$owners))?:'Not recorded']];
  foreach(['agreedaction'=>'Recommended action','rootcause'=>'Root cause','correction'=>'Correction','correctiveaction'=>'Corrective action','remarks'=>'Implementation evidence / records references','action_remarks'=>'Latest review feedback / effectiveness decision'] as $field=>$title)$sections[]=['title'=>$title,'text'=>$finding->$field?:'Not recorded'];
  $sections[]=['title'=>'Review & decision record','headings'=>['Role','Person','Recorded date','Record / outcome'],'rows'=>$this->reviews($finding)];
  $files=[];foreach(['issueFiles'=>['Finding evidence','issue_file'],'actionFiles'=>['Action evidence','action_file']] as $relation=>$type)foreach($finding->$relation as $file)if(trim((string)$file->{$type[1]})!==''&&$file->{$type[1]}!=='NULL')$files[]=[$type[0],AuditPresentation::filename($file->{$type[1]})];
  $sections[]=['title'=>'Evidence attachments','headings'=>['Evidence type','File name'],'rows'=>$files,'empty'=>'No attachments recorded.'];
  $sections[]=['title'=>'Record information','headings'=>['Created','Last updated','Current status'],'rows'=>[[AuditPresentation::date($finding->getRawOriginal('created_at'),true),AuditPresentation::date($finding->getRawOriginal('updated_at'),true),$finding->status?:'Not recorded']]];
  if(Schema::hasTable('module_workflow_events')){$events=DB::table('module_workflow_events')->where('module','audit')->where('record_id',$finding->id)->orderBy('id')->get();$history=[];foreach($events as $event){$changes=json_decode($event->changes,true)?:[];$history[]=[AuditPresentation::date($event->created_at,true),ucfirst(str_replace('_',' ',preg_replace('/^ncr_/','',$event->action))),$event->actor_type==='user'?$this->person($event->actor_id,true):'Administrator',$changes['remarks']['after']??$changes['action_remarks']['after']??$changes['processstage']['after']??'Finding details / ownership updated'];}if($history)$sections[]=['title'=>'Decision & implementation history','headings'=>['Recorded','Update','By','Decision / evidence'],'rows'=>$history];}
  return $sections;
 }
}
