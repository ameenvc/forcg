<?php
namespace App\Services;
use App\GovernanceHubDraft;
use App\GovernanceHubDraftContent;
use App\GovernanceHubDraftContentRichText;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class GovernanceDocumentation
{
 public function catalog():array{
  $items=config('governance_templates.procedures');
  $items['quality-manual']=['title'=>'Quality Manual','purpose'=>'A quality management framework tailored to ISO 9001 and your organization.'];
  $items['ims-manual']=['title'=>'Integrated Management System Manual','purpose'=>'One shared framework integrating your selected applicable standards.'];return $items;
 }
 public function compose(string $key,array $ids,array $profile):array{
  $catalog=$this->catalog();if(!isset($catalog[$key]))throw ValidationException::withMessages(['template'=>'Choose an available template.']);
  $standards=app(StandardsRegister::class)->choices()->whereIn('id',$ids)->values();
  if(!$ids||$standards->count()!==count(array_unique($ids)))throw ValidationException::withMessages(['standards'=>'Select applicable standards.']);
  $supported=config('governance_templates.standards');
  foreach($standards as $s)if(!isset($supported[$s->code.':'.$s->edition]))throw ValidationException::withMessages(['standards'=>'This edition has no supported CG template mapping yet. An administrator must select a supported edition; custom standards remain available in the central register.']);
  if($key==='quality-manual'&&($standards->count()!==1||$standards->first()->code!=='ISO 9001'))throw ValidationException::withMessages(['standards'=>'The Quality Manual requires ISO 9001 only. Use the IMS Manual for integrated standards.']);
  if($key==='ims-manual'&&$standards->count()<2)throw ValidationException::withMessages(['standards'=>'Select at least two applicable standards for an IMS Manual.']);
  $refs=[];foreach($standards as $s)$refs[]=$s->name.' | '.$s->code.':'.$s->edition.' | Amendments: '.($s->amendments?:'Not recorded — verify against licensed edition').' | Scope: '.($s->scope?:'Verify against organization scope').' | Sites: '.($s->sites?:'Verify applicability').' | Departments: '.($s->departments?:'Verify applicability').' | Company clause notes: '.($s->clauses?:'None recorded');
  $sections=[['title'=>'Document status and use','text'=>'Template — requires company review and approval. This original CG draft is a starting point, not evidence of certification or conformity. Verify all applicable requirements against the organization’s licensed editions and amendments. A manual is provided for operational usefulness; it is not claimed to be universally mandatory.'],['title'=>'Organization and scope','text'=>$profile['company_name']."\nScope: ".$profile['scope']."\nSites: ".$profile['sites']."\nProcesses and interactions: ".$profile['processes']],['title'=>'Standards and applicability','text'=>implode("\n",$refs)],['title'=>'Responsibilities and authority','text'=>$profile['responsibilities']]];
  if(isset(config('governance_templates.procedures')[$key])){
   $t=$catalog[$key];$sections[]=['title'=>'Purpose','text'=>$t['purpose']];$sections[]=['title'=>'Workflow responsibilities','text'=>$t['roles']];$sections[]=['title'=>'Process','text'=>implode("\n",array_map(function($n,$step){return $n.'. '.$step;},range(1,count($t['steps'])),$t['steps']))];
   $sections[]=['title'=>'Required records and evidence','text'=>$t['records']];
   $clauseRefs=[];foreach($standards as $s){
    $clause=$key==='compliance-management'?($s->code==='ISO 9001'?'8.2.2 (applicable statutory/regulatory product and service requirements)':'6.1.3, 9.1.2'):($key==='corrective-action'?'10.2':$t['clauses']);
    $clauseRefs[]=$s->code.':'.$s->edition.' — '.$clause;
   }
   $sections[]=['title'=>'Indicative clause references','text'=>implode("\n",$clauseRefs)."\nVerify applicability, subclauses and amendments against the controlled standard."];
   $sections[]=['title'=>'System workspace','text'=>route($t['route'])];
  }else{
   foreach([
    'Context and interested parties'=>'Maintain the organization’s context, relevant interested parties, obligations and process interfaces. Review internal/external changes and record how they affect scope, priorities and controls. Define any permitted non-applicability with a justified rationale.',
    'Leadership and policy'=>'Management establishes applicable policies, accountable roles, resources and communication arrangements. Record commitments and approval. For OH&S, define worker consultation and participation arrangements; do not infer them from software access.',
    'Planning'=>'Use the Risk register for risk and opportunity assessment and treatment. Maintain applicable legal obligations in Compliance. Set measurable objectives, responsibilities, resources and review dates in Objectives. For environmental and OH&S scope, assess aspects/impacts and hazards using approved methods and competent people.',
    'Support and documented information'=>'Define competence requirements, awareness, communications, infrastructure and monitoring resources. Use Document Management for controlled content, review, release and changes. Establish access, record retention and backup arrangements with verified responsibilities.',
    'Operational planning and control'=>'Map operational processes, acceptance criteria, outsourced activities, procurement and change controls. Tailor controls to actual products/services and site conditions. Define emergency response where applicable and keep records outside CG referenced when a workflow is not implemented in CG.',
    'Performance evaluation'=>'Use objective results, compliance evaluations and internal audit findings as inputs. Define monitoring methods, customer feedback where applicable, equipment checks and data validation. Management reviews suitability, performance, resources, changes and improvement opportunities; retain decisions and actions.',
    'Improvement'=>'Use NCR and corrective-action workflows to record the requirement, evidence, cause, actions, implementation and effectiveness verification. Consider wider risks and similar issues. Monitor improvements and verify sustained results.'
   ] as $title=>$text)$sections[]=['title'=>$title,'text'=>$text];
   foreach($standards as $s){$mapping=$supported[$s->code.':'.$s->edition];$sections[]=['title'=>$s->code.' focus and clause map','text'=>$mapping['themes']."\nSystem module coverage: ".implode("; ",array_map(function($module,$usage){return $module.": ".$usage;},array_keys($mapping['module_usage']),array_values($mapping['module_usage'])))."\nIndicative high-level references: ".implode('; ',array_map(function($theme,$clause){return ucfirst($theme).' — '.$clause;},array_keys($mapping['clauses']),array_values($mapping['clauses'])))."\nConfirm clause-level coverage, applicable amendments and evidence before approval."];}
   $sections[]=['title'=>'Supporting controlled procedures','text'=>implode("\n",array_map(function($t){return $t['title'].' — '.route($t['route']);},config('governance_templates.procedures')))];
  }
  $sections[]=['title'=>'Company tailoring and approval checklist','text'=>"Before release: verify scope and sites, policy commitments, named owners and authorities, operational controls, measurable criteria, legal sources, competence, retention periods, emergency arrangements where applicable, and evidence/record references. Set review frequency and triggers. Assign reviewers and approvers in the draft workflow; resolve all placeholders and comments. Do not claim an activity is implemented without evidence."];
  return ['title'=>$catalog[$key]['title'],'sections'=>$sections,'standards'=>$standards->map(function($s){return (array)$s;})->all(),'profile'=>$profile,'template'=>$key,'version'=>config('governance_templates.version')];
 }
 public function digest(int $id):string{
  $draft=GovernanceHubDraft::findOrFail($id);$contents=GovernanceHubDraftContent::where('document_id',$id)->where('is_deleted',false)->orderBy('position')->orderBy('id')->get();$sections=[];
  foreach($contents as $content)$sections[]=[$content->id,$content->title,$content->position,GovernanceHubDraftContentRichText::where('content_id',$content->id)->where('is_deleted',false)->orderBy('position')->orderBy('id')->get(['id','responsibility','rich_text','position'])->toArray()];
  return hash('sha256',json_encode([$draft->document_name,$draft->owner,$draft->doctype_id,$sections]));
 }
 public function generate(array $d,$user):GovernanceHubDraft{
  return DB::transaction(function()use($d,$user){
   // A stable client-profile row serializes repeat submissions within this installation.
   DB::table('governance_generation_profiles')->where('id',1)->lockForUpdate()->first();
   $existing=DB::table('governance_generations')->where('submission_token',$d['submission_token'])->first();
   if($existing){abort_unless((int)$existing->created_by===(int)$user->id,409);abort_if($existing->hub_id,409,'This submission has already been released. Open its controlled document from the library history.');return GovernanceHubDraft::findOrFail($existing->draft_id);}
   $profile=(array)DB::table('governance_generation_profiles')->where('id',1)->first();
   foreach(['company_name','scope','sites','processes','responsibilities'] as $field)if(empty(trim($profile[$field]??'')))throw ValidationException::withMessages(['profile'=>'Complete the organization profile before generating documents.']);
   $doc=$this->compose($d['template'],$d['standards'],$profile);$type=\App\Doctype::findOrFail($d['doctype_id']);
   $draft=GovernanceHubDraft::create(['drafted_by'=>$user->email,'document_name'=>$doc['title'],'type'=>$type->typename,'doctype_id'=>$type->id,'date'=>now()->format('Y-m-d'),'owner'=>$d['owner'],'procedure_type'=>'new_request','status'=>'Under Draft','is_deleted'=>false]);
   foreach($doc['sections'] as $i=>$section){$content=GovernanceHubDraftContent::create(['document_id'=>$draft->id,'title'=>$section['title'],'type'=>$type->typename,'doctype_id'=>$type->id,'position'=>$i+1,'is_deleted'=>false]);GovernanceHubDraftContentRichText::create(['content_id'=>$content->id,'draft_id'=>$draft->id,'rich_text'=>'<p>'.nl2br(e($section['text'])).'</p>','position'=>1,'is_deleted'=>false]);}
   DB::table('governance_generations')->insert(['submission_token'=>$d['submission_token'],'draft_id'=>$draft->id,'template_key'=>$d['template'],'template_version'=>$doc['version'],'created_by'=>$user->id,'snapshot'=>json_encode($doc,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'created_at'=>now(),'updated_at'=>now()]);return $draft;
  });
 }
}
