<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class ModuleRegisterIndex
{
 const RISK_STATES=['Under review','Rejected','Active Risk','Action under review','Completed','Awaiting Periodic Review'];
 public function installed(){return Schema::hasTable('module_register_index')&&Schema::hasTable('module_register_builds');}
 public function source($module){$q=DB::table($module==='risk'?'risks':'objectives');if($module==='objectives')$q->whereIn('status',ObjectiveInsightsService::STAGES);if($module==='risk'&&Schema::hasColumn('risks','deleted_at'))$q->whereNull('deleted_at');return $q;}
 public function ready($module){if(!$this->installed())return false;$build=DB::table('module_register_builds')->where('module',$module)->first();return $build&&(int)$build->source_count===$this->source($module)->count()&&(int)$build->source_count===DB::table('module_register_index')->where('module',$module)->count()&&($module==='risk'||(int)$build->cycle_epoch===app(ObjectiveCycleService::class)->bounds()['year']);}
 public function markBuilt($module){DB::table('module_register_builds')->updateOrInsert(['module'=>$module],['source_count'=>$this->source($module)->count(),'cycle_epoch'=>app(ObjectiveCycleService::class)->bounds()['year'],'updated_at'=>now()]);}
 public function refresh($module,array $ids){
  if(!$this->installed()||!$ids)return;$pk=$module==='risk'?'Rid':'Oid';$records=$this->source($module)->whereIn($pk,$ids)->orderBy($pk)->lockForUpdate()->get();$found=$records->pluck($pk)->all();DB::table('module_register_index')->where('module',$module)->whereIn('record_id',array_diff($ids,$found))->delete();
  $departments=DB::table('departments')->pluck('departmentname','id');$tokens=[];foreach($records as $r)$tokens=array_merge($tokens,array_map('trim',explode(',',(string)($r->responsibility??$r->risk_owner??''))));$tokens=array_unique(array_filter($tokens));
  $people=collect();if($tokens){$userIds=array_values(array_filter($tokens,'ctype_digit'));$people=DB::table('users')->where(function($q)use($tokens,$userIds){$q->whereIn('email',$tokens)->orWhereIn('name',$tokens);if($userIds)$q->orWhereIn('id',$userIds);})->get(['id','name','email','employeeid']);}
  $lookup=[];foreach($people as $p)foreach([(string)$p->id,$p->email,$p->name] as $key)$lookup[$key]=$p;
  $rows=collect();if($module==='objectives'){
   $family=$records->keyBy('Oid');$pending=$records->filter(function($r){return empty($r->objective_series_key)&&!empty($r->parents_id);})->pluck('parents_id')->all();$seen=[];
   for($depth=0;$pending&&$depth<100;$depth++){$missing=array_values(array_diff(array_unique($pending),$family->keys()->all(),$seen));if(!$missing)break;$seen=array_merge($seen,$missing);$parents=DB::table('objectives')->whereIn('Oid',$missing)->get();foreach($parents as $p)$family[$p->Oid]=$p;$pending=$parents->filter(function($p){return empty($p->objective_series_key)&&!empty($p->parents_id);})->pluck('parents_id')->all();}
   $reports=DB::table('objreport')->whereIn('Oid',$found)->get();$depts=$departments->map(function($name,$id){return (object)['id'=>$id,'departmentname'=>$name];})->values();$rows=app(ObjectiveInsightsService::class)->build($depts,$family->values(),$reports,['period'=>'all'])['rows']->keyBy('id');
  }
  foreach($records as $r){$id=(int)$r->$pk;$ownerIds=[];$names=[];foreach(explode(',',(string)($module==='risk'?($r->risk_owner??''):($r->responsibility??''))) as $token){$token=trim($token);$p=$lookup[$token]??null;$names[]=$p?$p->name:$token;if($p)$ownerIds[]=$p->id;}$owner=implode(', ',array_unique(array_filter($names)))?:'Not assigned';
   if($module==='objectives'){$row=$rows->get($id);if(!$row){DB::table('module_register_index')->where(['module'=>$module,'record_id'=>$id])->delete();continue;}}
   else $row=['id'=>$id,'reference'=>$r->grp_id?:'#'.$id,'name'=>$r->riskname,'department'=>$departments[$r->riskarea]??'Not recorded','stage'=>$r->action_status,'rank'=>in_array($r->rank,['High','Moderate','Low'])?$r->rank:'Unassessed','response'=>$r->risk_response,'due'=>app(ObjectiveCycleService::class)->date($r->next_review_date??null)];
   $row['owners']=$owner;$row['legacy_reference']=$r->legacy_reference??null;
   DB::table('module_register_index')->updateOrInsert(['module'=>$module,'record_id'=>$id],['reference'=>$row['reference'],'name'=>mb_substr($row['name'],0,255),'department_id'=>is_numeric($module==='risk'?$r->riskarea:$r->department)?(int)($module==='risk'?$r->riskarea:$r->department):null,'division_id'=>$r->division_id??null,'area_id'=>$r->area_id??null,'status'=>$row['stage'],'rank'=>$module==='risk'?$row['rank']:null,'riskgroup'=>$module==='risk'?$r->riskgroup:null,'cycle_scope'=>$row['cycle']['period']??null,'cycle_year'=>$row['cycle']['year']??null,'series_key'=>$row['series']??null,'outcome'=>$row['outcome']??null,'due_date'=>$row['due'],'owner_ids'=>','.implode(',',array_unique($ownerIds)).',','search_text'=>mb_strtolower(implode(' ',[$row['reference'],$r->legacy_reference??'',$r->objective_reference??'',$row['name'],$row['department'],$owner,$r->riskgroup??'',$row['stage']])),'payload'=>json_encode($row),'updated_at'=>now()]);
  }
  // A delta update never declares an incomplete initial build complete.
  DB::table('module_register_builds')->where('module',$module)->update(['source_count'=>$this->source($module)->count(),'updated_at'=>now()]);
 }
 public function refreshObjectiveSeries(array $ids,array $keys){if(!$this->installed())return;$related=DB::table('module_register_index')->where('module','objectives')->whereIn('series_key',array_filter($keys))->pluck('record_id')->all();foreach(array_chunk(array_unique(array_merge($ids,$related)),100) as $batch)$this->refresh('objectives',$batch);}
 public function query($module,array $f=[]){
  $q=DB::table('module_register_index')->where('module',$module);
  if($module==='risk'){if(($f['scope']??'')!=='all')$q->whereIn('status',self::RISK_STATES);if(!empty($f['rank']))$q->where('rank',$f['rank']);if(!empty($f['riskgroup']))$q->where('riskgroup',$f['riskgroup']);}
  else{if(($f['period']??(!empty($f['year'])?'all':'current'))!=='all')$q->where('cycle_scope',$f['period']??'current');if(!empty($f['year']))$q->where('cycle_year',$f['year']);if(!empty($f['series']))$q->where('series_key',$f['series']);
   $metric=$f['metric']??'';if(in_array($metric,['met','below','unreported','criteria']))$q->where('status','Approved')->where('outcome',$metric);if($metric==='approved')$q->where('status','Approved');if($metric==='pending')$q->whereIn('status',['Review Pending','Reviewed']);if($metric==='changes')$q->whereIn('status',['Rejected','Resubmit']);if($metric==='attention')$q->where(function($q){$q->whereIn('status',['Review Pending','Reviewed','Rejected','Resubmit'])->orWhere(function($q){$q->where('status','Approved')->where('outcome','<>','met');});});
  }
  foreach(['department'=>'department_id','division'=>'division_id','area'=>'area_id'] as $key=>$col)if(!empty($f[$key]))$q->where($col,$f[$key]);
  if(!empty($f['owner']))$q->where('owner_ids','like','%,'.(int)$f['owner'].',%');if(!empty($f['status']))$q->where('status',$f['status']);
  if(trim($f['q']??'')!==''){$text=mb_strtolower(trim($f['q']));$text=str_replace(['!','%','_'],['!!','!%','!_'],$text);$q->whereRaw("search_text LIKE ? ESCAPE '!'",['%'.$text.'%']);}
  return $q;
 }
 public function rebuild($module,$progress=null){if(!$this->installed())return;DB::table('module_register_builds')->where('module',$module)->delete();$pk=$module==='risk'?'Rid':'Oid';$this->source($module)->orderBy($pk)->select($pk)->chunkById(100,function($rows)use($module,$pk,$progress){DB::transaction(function()use($module,$rows,$pk){$this->refresh($module,$rows->pluck($pk)->all());});if($progress)$progress($rows->count());},$pk);$valid=$this->source($module)->select($pk);DB::table('module_register_index')->where('module',$module)->whereNotIn('record_id',$valid)->delete();$this->markBuilt($module);}
}
