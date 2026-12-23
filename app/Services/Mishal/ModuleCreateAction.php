<?php
namespace App\Services\Mishal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Validation\ValidationException;
class ModuleCreateAction
{
 private function requiredTables(array $tables){foreach($tables as $table)abort_unless(Schema::hasTable($table),503,'This workflow needs setup before Michael can execute it.');}
 private function users(){return \App\User::where('approved',true)->where('is_email_verified',true)->get();}
 private function usersOptions($users,$email=false){$out=[];foreach($users as $user)$out[]=['value'=>(string)($email?$user->email:$user->id),'label'=>$user->name.(!empty($user->employeeid)?' · '.$user->employeeid:'')];return $out;}
 public function schema($tool):array{
  $this->requiredTables(['departments','users']);$users=$this->users();$departments=DB::table('departments');if(Schema::hasColumn('departments','is_active'))$departments->where('is_active',1);if(Schema::hasColumn('departments','deleted_at'))$departments->whereNull('deleted_at');$departments=ActionFields::options($departments->orderBy('departmentname')->pluck('departmentname','id')->all());$f=ActionFields::class;$people=$this->usersOptions($users);
  if($tool==='risk.create'){
   $this->requiredTables(['risks','risknames','riskreviewers']);$reviewers=$users->whereIn('email',DB::table('riskreviewers')->pluck('email')->all());
   return [$f::field('riskarea','Department','select',$departments),$f::field('riskgroup','Risk group','select',$f::options(DB::table('risknames')->pluck('riskgroups','riskgroups')->all())),$f::field('riskname','Risk name','text',[],true,['max'=>190]),$f::field('riskdec','Risk description','textarea'),$f::field('riskscr','Risk source','select',$f::options(['Internal'=>'Internal','External'=>'External','Both'=>'Both']),false),$f::field('riskdri','Risk drivers','textarea',[],false),$f::field('existing_controls','Existing controls','textarea',[],false),$f::field('impa','Impact','select',$f::options(array_combine(['High','Moderate','Low'],['High','Moderate','Low']))),$f::field('like','Likelihood','select',$f::options(array_combine(['High','Moderate','Low'],['High','Moderate','Low']))),$f::field('riskreviewer_id','Risk reviewer','select',$this->usersOptions($reviewers)),$f::field('risk_response','Response strategy','select',$f::options(Schema::hasTable('riskstrategies')?DB::table('riskstrategies')->pluck('name','name')->all():[]))];
  }
  if($tool==='objective.create'){
   $this->requiredTables(['objectives','objective_types','user_gates']);$reviewIds=DB::table('user_gates')->where('key','objective-reviewer')->pluck('users_id');$approverIds=DB::table('user_gates')->where('key','objective-approver')->pluck('users_id');
   return [$f::field('department','Department','select',$departments),$f::field('objectives','Objective name','text',[],true,['max'=>190]),$f::field('description','Objective statement','textarea'),$f::field('objective_type','Objective type','multi',$f::options(DB::table('objective_types')->pluck('name','id')->all())),$f::field('baseline','Verified baseline','number',[],false),$f::field('otarget','Numeric target','number'),$f::field('unit','Measurement unit (for example %, kWh or tonnes)'),$f::field('nature','Success direction','select',$f::options(['increase'=>'Increase','decrease'=>'Decrease'])),$f::field('fromdate','Start date','date'),$f::field('todate','End date','date'),$f::field('tardate','Target date','date'),$f::field('span','Program span','select',$f::options(['Short'=>'Short','Medium'=>'Medium','Long'=>'Long'])),$f::field('frequency','Monitoring frequency','select',$f::options(['Monthly'=>'Monthly','Quarterly'=>'Quarterly','Half yearly'=>'Half yearly','Yearly'=>'Yearly'])),$f::field('responsibility','Responsible people','multi',$this->usersOptions($users,true)),$f::field('reviewers','Reviewers','multi',$this->usersOptions($users->whereIn('id',$reviewIds))),$f::field('approver','Approver','select',$this->usersOptions($users->whereIn('id',$approverIds))),$f::field('methodology','Measurement / delivery method','textarea'),$f::field('resources','Required resources','textarea')];
  }
  $this->requiredTables(['risks','mitigations']);$risks=\App\Risk::whereIn('action_status',['Active Risk','Awaiting Periodic Review'])->get()->filter(function($r){return app(\App\Services\ModuleWorkflowAccess::class)->risk($r,'edit');});$riskOptions=[];foreach($risks as $risk)$riskOptions[]=['value'=>(string)$risk->Rid,'label'=>$risk->grp_id.' · '.$risk->riskname];
  return [$f::field('risk_id','Risk to mitigate','select',$riskOptions),$f::field('department_id','Responsible department','select',$departments),$f::field('action_name','Action name','text',[],true,['max'=>190]),$f::field('action_description','Action description','textarea'),$f::field('owner','Action owner','select',$people),$f::field('priority_level','Priority','select',$f::options(['high'=>'High','medium'=>'Medium','low'=>'Low'])),$f::field('due_date','Due date','date'),$f::field('resource_required','Required resources','textarea',[],false),$f::field('cost_estimate','Estimated cost','number',[],false)];
 }
 public function seed($tool,$message,array $fields,array $schema):array{
  foreach($schema as $field)if(in_array($field['key'],['riskarea','department','department_id']))foreach($field['options'] as $option)if(mb_stripos($message,$option['label'])!==false)$fields[$field['key']]=$option['value'];return $fields;
 }
 public function prepare($tool,array $fields):array{
  $schema=$this->schema($tool);$fields=ActionFields::validate($fields,$schema,true);
  $request=Request::create('/','POST',$fields);
  if($tool==='objective.create'){$fields['cycle_tracking']='dated';$request->merge($fields);app(\App\Services\ObjectiveMeasurement::class)->prepare($request,true);app(\App\Services\ModuleInputValidation::class)->objective($request->all());$fields=$request->all();}
  if($tool==='mitigation.create'){$risk=\App\Risk::where('Rid',$fields['risk_id'])->firstOrFail();abort_unless(app(\App\Services\ModuleWorkflowAccess::class)->risk($risk,'edit'),403);$fields['cost_estimate']=$fields['cost_estimate']===''?null:$fields['cost_estimate'];$fields['status']='not_started';$fields['progress']=0;$fields['linked_risks_present']='1';$parentVersion=app(\App\Services\ModuleRecordVersion::class)->token($risk);app(\App\Services\ModuleInputValidation::class)->mitigation($fields,true);}
  return ['data'=>$fields,'summary'=>ActionFields::summary($fields,$schema),'record_count'=>1,'parent_version'=>$parentVersion??null,'notices'=>['Creates a record in the existing workflow; it does not approve or close it.','Existing workflow notifications may be sent after confirmation.']];
 }
 public function execute($tool,array $prepared,$runId):array{
  $map=['risk.create'=>['RiskController','insertrisk','risks','Rid','grp_id','risk.detail'],'objective.create'=>['ObjectivesController','Insertobjectives','objectives','Oid','objective_id','user.objective.detail'],'mitigation.create'=>['MitigationController','store','mitigations','id','action_id','mitigations.detail']];[$controller,$method,$table,$pk,$ref,$route]=$map[$tool];
  $request=Request::create('/mishal-action','POST',$prepared['data']+['_submission_token'=>$runId]);$request->setLaravelSession(app('session.store'));$request->setUserResolver(function(){return Auth::user();});
  $routeObject=new Route('POST','/mishal-action',['uses'=>'App\\Http\\Controllers\\'.$controller.'@'.$method]);$request->setRouteResolver(function()use($routeObject){return $routeObject;});
  DB::table('modenadisable')->lockForUpdate()->first();$before=(int)DB::table($table)->max($pk);
  app(\App\Http\Middleware\ModuleWriteSafety::class)->handle($request,function($req)use($controller,$method){return app('App\\Http\\Controllers\\'.$controller)->$method($req);});
  if(!$request->attributes->get('module_saved'))throw ValidationException::withMessages(['action'=>'The workflow did not save this record. Review the required details in its form.']);
  $record=DB::table($table)->where($pk,'>',$before)->orderBy($pk)->first();if(!$record)throw new \RuntimeException('The created record could not be resolved.');
  return ['records'=>[['id'=>$record->$pk,'reference'=>$record->$ref,'url'=>route($route,$record->$pk)]],'message'=>'Created through the existing workflow. Required reviews and approvals remain in place.'];
 }
}
