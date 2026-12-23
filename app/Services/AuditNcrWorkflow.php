<?php
namespace App\Services;
class AuditNcrWorkflow
{
 public function describe($finding=null):array{
  $stage=$finding->processstage??'';$closed=$finding&&in_array(strtolower((string)$finding->status),['closed','closed after due'],true);
  $manager=$finding&&((int)($finding->is_need_auditee_verify??0)===1||strpos($stage,'HOD')!==false);
  $current=$finding?1:0;$rework='';
  if($stage==='HOD Review awaiting')$current=2;
  if($stage==='Actions Proposed')$current=3;
  if(in_array($stage,['Action Reviewed, OK','Action Approved','Actions Approved','Need More Action'],true))$current=4;
  if($stage==='Actions Completed'&&($finding->impl_status??'')==='Completed-100%')$current=5;
  if(in_array($stage,['HOD Rejected','Action Reviewed, Not OK'],true)){$current=1;$rework='The response needs changes. Update the root cause and action plan, then resubmit for review.';}
  if($stage==='Need More Action')$rework='The reviewer requested more action or evidence before closure.';
  if(!$closed&&in_array($stage,['Accomplished','Closed','closed','closed after due'],true)){$current=5;$rework='The recorded closure stage does not match the open record status. Ask the coordinator to confirm the NCR status.';}
  if($closed)$current=6;
  $definitions=[['Open NCR','Record the requirement, finding, evidence, owner and due date.','Auditor / coordinator'],['Investigate & respond','Record correction, verified root cause and proposed corrective action.','Responsible owner'],['Department-head review','Review the proposed response when manager verification is required.','Assigned department head'],['Review action plan','Accept the plan or request changes.','Authorized reviewer'],['Implement actions','The responsible person records implementation progress and evidence / records references; report 100% for independent verification.','Responsible owner'],['Verify & decide closure','Independently verify implementation evidence and corrective-action effectiveness; record the decision and close or request further work.','Authorized closure reviewer'],['Closed','Retain the NCR, decisions and evidence.','Record retained']];$steps=[];
  foreach($definitions as $index=>$definition){$optional=$index===2&&!$manager;$steps[]=['label'=>$definition[0],'description'=>$definition[1],'role'=>$definition[2],'state'=>$optional?'optional':($finding?($index===$current?'current':($index<$current?'earlier':'upcoming')):($index===0?'current':'upcoming'))];}
  $milestones=[];if($finding)foreach(['created_at'=>'Opened','hod_reviewed_by_date'=>'Department-head review recorded','reviewed_by_date'=>'Reviewer date recorded','closed'=>$closed?'Closed':'Previous closure recorded'] as $field=>$label){$value=$finding instanceof \Illuminate\Database\Eloquent\Model?$finding->getRawOriginal($field):($finding->$field??null);if($value)$milestones[$label]=AuditPresentation::date($value,true);}
  return ['milestones'=>$milestones,'steps'=>$steps,'current'=>$definitions[$current][0],'next_role'=>$definitions[$current][2],'rework'=>$rework,'stage'=>$finding?AuditPresentation::label($stage):'Not opened yet','closed'=>$closed];
 }
}
