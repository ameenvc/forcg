<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\ModuleWorkflowAccess;
use App\Services\ModuleRecordVersion;

class ModuleWriteSafety
{
 public function handle($request,Closure $next){
  $action=$request->route()->getActionName();$parts=explode('@',$action);$controller=class_basename($parts[0]);$method=$parts[1]??'';
  $maps=[
   'RiskController'=>['resubmitrisk'=>['riskid','edit'],'updaterisk'=>['posted','review'],'updatereview'=>['posted','review'],'disapproving'=>['id','review'],'reopen'=>['posted','edit'],'closure'=>['Rid','review'],'responsive'=>['posted','edit'],'usereditsubmit'=>['riskid','edit'],'updateriskowner'=>['id','assign'],'delete'=>['val','delete'],'editrequest'=>['sno','edit'],'insertriskopportunity'=>['riskid','edit']],
   'ObjectivesController'=>['updateobjective'=>['id','edit'],'updatereport'=>['posted','report'],'updateresponsibleperson'=>['objective_id','responsibility'],'resubmitobjectives'=>['Oid','resubmit'],'updateobjectives'=>['posted','review'],'updateapprove'=>['posted','approve'],'rejecting'=>['id','reject'],'ajaxReview'=>['ids','review'],'ajaxApprove'=>['ids','approve'],'changeReviewer'=>['Oid','assign'],'changeApprover'=>['Oid','assign'],'delete'=>['val','delete'],'deletequarters'=>['@id','edit'],'updateCAR'=>['@id','report'],'closing'=>['id','edit'],'editrequest_obj'=>['sno','edit']],
   'MitigationController'=>['update'=>['@id','edit'],'destroy'=>['@id','edit'],'changeProgress'=>['@id','edit'],'closeMitigation'=>['@id','close']]
  ];
  $create=in_array($controller.'@'.$method,['RiskController@insertrisk','ObjectivesController@Insertobjectives','ObjectivesController@repeatobjectives','MitigationController@store'],true);
  $entry=$maps[$controller][$method]??null;if(!$entry&&!$create)return $next($request);
  abort_unless(Auth::check()||Auth::guard('admin')->check(),401);
  $module=$controller==='RiskController'?'risk':($controller==='ObjectivesController'?'objectives':'mitigation');
  $flag=$module==='objectives'?'objectives':'riskmanagement';$enabled=DB::table('modenadisable')->first();abort_unless($enabled&&(int)($enabled->$flag??0)===1,403);
  $table=['risk'=>'risks','objectives'=>'objectives','mitigation'=>'mitigations'][$module];$pk=['risk'=>'Rid','objectives'=>'Oid','mitigation'=>'id'][$module];
  $ids=$entry?($entry[0][0]==='@'?$request->route(substr($entry[0],1)):$request->input($entry[0])):[];
  $ids=$entry?(is_array($ids)?$ids:[$ids]):[];if($entry)abort_if(!$ids||count($ids)>100||count(array_filter($ids,function($id){return !ctype_digit((string)$id)||(int)$id<1;})),422,'Choose valid records.');
  $token=$request->input('_submission_token');$deduplicate=$create&&is_string($token)&&preg_match('/^[a-f0-9-]{32,64}$/i',$token)&&Schema::hasTable('module_write_requests');
  $requestKey=$deduplicate?hash('sha256',(Auth::guard('admin')->check()?'admin':'user').':'.Auth::id().':'.$action.':'.$token):null;
  $fingerprint=$this->fingerprint($request->except(['_token','_record_version']));
  $run=function()use($request,$next,$entry,$ids,$module,$table,$pk,$action,$method,$requestKey,$fingerprint,$create){
   if($create)DB::table('modenadisable')->lockForUpdate()->first();
   if($requestKey){$existing=DB::table('module_write_requests')->where('request_key',$requestKey)->lockForUpdate()->first();if($existing){abort_unless(hash_equals($existing->fingerprint,$fingerprint),409,'This submission key was already used with different details.');abort_unless($existing->redirect_url,409,'This submission is already in progress.');return redirect($existing->redirect_url);}DB::table('module_write_requests')->insert(['request_key'=>$requestKey,'fingerprint'=>$fingerprint,'created_at'=>now(),'updated_at'=>now()]);}
   $before=[];$periodBefore=[];sort($ids,SORT_NUMERIC);
   foreach($ids as $id){$record=DB::table($table)->where($pk,$id)->lockForUpdate()->first();abort_unless($record,404);abort_if(!empty($record->deleted_at),404);
    if($module==='objectives'&&$entry[1]==='review'){
     abort_unless(in_array(trim((string)$record->status),['Review Pending','Resubmit'],true)
      &&($record->closetype??'')!=='Closed'&&($record->objective_lifecycle??'')!=='archived',
      409,'This objective is no longer awaiting review. Open the register to see its current status.');
    }
    $denied=$module==='objectives'&&$entry[1]==='review'
     ? 'This review requires an assigned Objective Reviewer or an Objective Reviewer with access to the Objectives module.'
     : 'You are not assigned or permitted to perform this action.';
    abort_unless(app(ModuleWorkflowAccess::class)->{$module==='objectives'?'objective':$module}($record,$entry[1]),403,$denied);
    if(count($ids)===1&&$request->filled('_record_version')&&!hash_equals(app(ModuleRecordVersion::class)->token($record),(string)$request->input('_record_version'))){
     if($request->expectsJson())abort(409,'This record changed since the form was opened. Reload it before saving.');
     $submitted=$request->only(['objectives','objname','description','baseline','otarget','target','unit','nature','fromdate','todate','tardate','methodology','resources','riskname','riskdec','riskdri','existing_controls','impa','like','risk_response','action_name','action_description','due_date','priority_level','process']);
     $current=(array)$record;$latest=$module==='risk'?route('risk.detail',$id):($module==='objectives'?route('user.objective.detail',$id):route('mitigations.detail',$id));
     throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->view('shared.forms.edit-conflict',compact('module','submitted','current','latest'),409));
    }
    $before[$id]=(array)$record;if($method==='updatereport')$periodBefore[$id]=$this->reportValues($id);
   }
   $lastCreatedId=$create?DB::table($table)->max($pk):null;
   $response=$next($request);
   $anyChanged=false;
   foreach($before as $id=>$old){
    if(!session()->has('errors')&&$response->getStatusCode()<400&&$module==='objectives'&&in_array($method,['updateobjective','resubmitobjectives'],true)&&$request->filled('nature')&&app(\App\Services\ObjectiveMeasurement::class)->ready())DB::table($table)->where($pk,$id)->update(['measurement_config'=>json_encode(app(\App\Services\ObjectiveMeasurement::class)->requestConfig($request))]);
    $new=(array)DB::table($table)->where($pk,$id)->first();
    if($module==='objectives'&&$method==='updateobjective'&&($old['status']??'')==='Approved'){
     $definition=['objectives','description','otarget','unit','target_nature','fromdate','todate','tardate','frequency','methodology','measurement_config'];
     $material=false;foreach($definition as $field)if(($field!=='measurement_config'||in_array($new['target_nature']??'', ['range','milestone','yes_no']))&&($old[$field]??null)!==($new[$field]??null))$material=true;
     if($material){$reset=array_intersect_key(['status'=>'Review Pending','new_reviewedby'=>null,'new_approvedby'=>null,'reviewed_by'=>null,'approved_by'=>null,'reviewed_at'=>null,'approved_at'=>null],$new);DB::table($table)->where($pk,$id)->update($reset);session()->flash('msg','Objective changes saved and returned for review.');$new=array_merge($new,$reset);}
    }
    if($module==='risk'&&$entry[1]==='edit'&&(($old['impa']??null)!==($new['impa']??null)||($old['like']??null)!==($new['like']??null))){$reset=array_intersect_key(['action_status'=>'Under review','status'=>'NO','approved_by'=>null,'reviewed_by'=>null],$new);DB::table($table)->where($pk,$id)->update($reset);$new=array_merge($new,$reset);session()->flash('msg','Risk assessment changes saved and returned for review.');}
    if($old!==$new||($method==='updatereport'&&$periodBefore[$id]!==$this->reportValues($id)))$anyChanged=true;
   }
   $successful=$response->getStatusCode()<400&&($request->attributes->get('module_saved')||$anyChanged||(!session()->has('errmsg')&&!session()->has('errors')));

   if($successful&&in_array($module,['risk','objectives'])){ $indexIds=$create?DB::table($table)->where($pk,'>',(int)$lastCreatedId)->pluck($pk)->all():$ids;app(\App\Services\ModuleRegisterIndex::class)->refresh($module,$indexIds); }
   if($requestKey){if($successful&&method_exists($response,'getTargetUrl'))DB::table('module_write_requests')->where('request_key',$requestKey)->update(['redirect_url'=>$response->getTargetUrl(),'updated_at'=>now()]);else DB::table('module_write_requests')->where('request_key',$requestKey)->delete();}
   if($successful&&Schema::hasTable('module_workflow_events'))foreach($before as $id=>$old){$new=(array)DB::table($table)->where($pk,$id)->first();$diff=[];foreach(array_unique(array_merge(array_keys($old),array_keys($new))) as $key)if(($old[$key]??null)!==($new[$key]??null))$diff[$key]=['before'=>$old[$key]??null,'after'=>$new[$key]??null];if($module==='objectives'&&$diff&&in_array($method,['updateobjectives','updateapprove','rejecting'],true))$diff['status']=['before'=>$old['status']??null,'after'=>$new['status']??null];if($method==='updatereport'){$after=$this->reportValues($id);foreach(array_unique(array_merge(array_keys($periodBefore[$id]),array_keys($after))) as $field)if(($periodBefore[$id][$field]??null)!==($after[$field]??null))$diff[$field]=['before'=>$periodBefore[$id][$field]??null,'after'=>$after[$field]??null];}if($module==='risk'&&(isset($diff['impa'])||isset($diff['like'])))$diff['assessment_criteria_version']=['before'=>null,'after'=>\App\Services\RiskAssessment::VERSION];if($diff)DB::table('module_workflow_events')->insert(['module'=>$module,'record_id'=>$id,'action'=>$method,'actor_type'=>Auth::getDefaultDriver()==='admin'?'admin':'user','actor_id'=>Auth::id(),'changes'=>json_encode($diff),'created_at'=>now(),'updated_at'=>now()]);}
   if($successful&&$request->filled('_draft_key')&&Schema::hasTable('module_form_drafts'))DB::table('module_form_drafts')->where(['owner_type'=>Auth::guard('admin')->check()?'admin':'user','owner_id'=>Auth::id(),'module'=>$module==='mitigation'?'risk':$module,'form_key'=>$request->input('_draft_key')])->delete();
   return $response;
  };
  try{return DB::transaction($run);}catch(\Illuminate\Database\QueryException $e){if($requestKey&&($e->getCode()==='23000'||$e->getCode()==='23505'))abort(409,'This submission is already being processed.');throw $e;}
 }
 private function fingerprint($value): string{
  $normalize=function($data)use(&$normalize){if($data instanceof \Symfony\Component\HttpFoundation\File\UploadedFile)return ['name'=>$data->getClientOriginalName(),'digest'=>hash_file('sha256',$data->getRealPath())];if(is_array($data)){ksort($data);return array_map($normalize,$data);}return $data;};
  return hash('sha256',json_encode($normalize($value),JSON_INVALID_UTF8_SUBSTITUTE));
 }
 private function reportValues($id): array{
  $values=[];foreach(DB::table('objreport')->where('Oid',$id)->orderBy('slno')->get() as $row){$prefix=trim(($row->year??'').' '.($row->quarter??'')).' (report #'.$row->slno.')';$values[$prefix.' target']=$row->target;$values[$prefix.' actual']=$row->achieved;}return $values;
 }

}
