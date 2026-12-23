<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RiskKriService
{
 public function ready(): bool{return Schema::hasTable('risk_kri_indicators')&&Schema::hasTable('risk_kri_readings')&&Schema::hasTable('risk_kri_changes');}
 public function scaled($value): int{
  $value=is_float($value)?sprintf('%.6F',$value):(string)$value;$negative=substr($value,0,1)==='-';$parts=explode('.',ltrim($value,'-'),2);$result=((int)$parts[0])*1000000+(int)str_pad($parts[1]??'',6,'0');return $negative?-$result:$result;
 }
 public function evaluate($indicator,$value): string{
  $value=$this->scaled($value);$warning=$this->scaled($indicator->warning_threshold);$critical=$this->scaled($indicator->critical_threshold);
  if($indicator->direction==='above')return $value>=$critical?'critical':($value>=$warning?'warning':'normal');
  return $value<=$critical?'critical':($value<=$warning?'warning':'normal');
 }
 public function snapshot($indicator): array{
  return array_intersect_key((array)$indicator,array_flip(['name','unit','direction','warning_threshold','critical_threshold','interval_days','data_source','owner_id','version']));
 }
 public function query(){
  return DB::table('risk_kri_indicators as k')->join('risks as r','r.Rid','=','k.risk_id')->whereNull('r.deleted_at')
   ->select('k.*','r.riskname','r.grp_id','r.action_status')->selectSub(DB::table('risk_kri_readings as v')->select('v.id')->whereColumn('v.indicator_id','k.id')->orderByDesc('v.observed_on')->orderByDesc('v.id')->limit(1),'latest_reading_id');
 }
 public function present($indicator,$reading): array{
  $current=$reading&&(int)$reading->definition_version===(int)$indicator->version;
  $anchor=Carbon::parse($current?$reading->observed_on:$indicator->updated_at)->startOfDay();$due=$anchor->addDays((int)$indicator->interval_days);
  $closed=($indicator->action_status??'')==='Closed';
  return ['status'=>$closed?'risk closed':($indicator->archived?'archived':(!$reading?'no data':(!$current?'new reading required':$this->evaluate($indicator,$reading->value)))), 'reading'=>$reading,'reading_unit'=>$reading?((json_decode($reading->definition_snapshot??'{}',true)?:[])['unit']??($current?$indicator->unit:'')):'','due'=>$due->toDateString(),'overdue'=>!$closed&&!$indicator->archived&&$due->lt(Carbon::today())];
 }
 public function summaries($indicators){
  $readings=DB::table('risk_kri_readings')->whereIn('id',collect($indicators)->pluck('latest_reading_id')->filter())->get()->keyBy('id');
  return collect($indicators)->map(function($indicator)use($readings){$indicator->summary=$this->present($indicator,$readings->get($indicator->latest_reading_id));return $indicator;});
 }
 public function forRisk($id,$limit=null){if(!$this->ready())return collect();$query=$this->query()->where('k.risk_id',$id)->where('k.archived',false)->orderBy('k.name');$items=$this->summaries($query->get());if($limit)$items=$items->sortBy(function($item){$summary=$item->summary;$rank=['critical'=>0,'warning'=>1,'no data'=>3,'new reading required'=>3,'normal'=>4][$summary['status']]??5;return $summary['overdue']?min(2,$rank):$rank;})->take((int)$limit)->values();return $items;}
 public function record(int $id,array $data,int $actor,string $actorType){
  return DB::transaction(function()use($id,$data,$actor,$actorType){
   $indicator=DB::table('risk_kri_indicators')->where('id',$id)->lockForUpdate()->first();abort_unless($indicator&&!$indicator->archived,409,'This indicator is archived.');
   if((int)$data['definition_version']!==(int)$indicator->version)throw ValidationException::withMessages(['value'=>'The indicator definition changed. Reload it before recording a reading.']);
   $existing=DB::table('risk_kri_readings')->where('indicator_id',$id)->where('submission_key',$data['submission_key'])->first();
   if($existing){
    if($this->scaled($existing->value)!==$this->scaled($data['value'])||$existing->observed_on!==$data['observed_on']||$existing->evidence_reference!==$data['evidence_reference']||($existing->notes??'')!==($data['notes']??'')||($existing->correction_reason??'')!==($data['correction_reason']??''))throw ValidationException::withMessages(['value'=>'This submission key was already used with different values. Reload before continuing.']);
    return (int)$existing->id;
   }
   if(DB::table('risk_kri_readings')->where('indicator_id',$id)->where('observed_on',$data['observed_on'])->exists()&&mb_strlen(trim($data['correction_reason']??''))<10)throw ValidationException::withMessages(['correction_reason'=>'Explain the correction in at least 10 characters. The original reading will be retained.']);
   return DB::table('risk_kri_readings')->insertGetId(['indicator_id'=>$id,'observed_on'=>$data['observed_on'],'value'=>$data['value'],'status'=>$this->evaluate($indicator,$data['value']),'definition_version'=>$indicator->version,'definition_snapshot'=>json_encode($this->snapshot($indicator)),'evidence_reference'=>$data['evidence_reference'],'notes'=>$data['notes']??null,'correction_reason'=>$data['correction_reason']??null,'actor_id'=>$actor,'actor_type'=>$actorType,'submission_key'=>$data['submission_key'],'created_at'=>now(),'updated_at'=>now()]);
  });
 }
 public function change($id,array $values,int $actor,string $type,string $reason=''){
  try{return DB::transaction(function()use($id,$values,$actor,$type,$reason){
   $before=$id?DB::table('risk_kri_indicators')->where('id',$id)->lockForUpdate()->first():null;
   if($id){abort_unless($before,404);$expected=$values['expected_version']??null;unset($values['expected_version']);abort_unless((int)$expected===(int)$before->version,409,'This indicator changed. Reload before editing.');$changed=false;foreach($values as $field=>$value){$old=$before->$field??null;if(in_array($field,['warning_threshold','critical_threshold'],true)?$this->scaled($old)!==$this->scaled($value):(string)$old!==(string)$value)$changed=true;}if(!$changed)return $id;$values['version']=$before->version+1;$values['updated_at']=now();DB::table('risk_kri_indicators')->where('id',$id)->update($values);}
   else{$values['created_at']=$values['updated_at']=now();$values['version']=1;$id=DB::table('risk_kri_indicators')->insertGetId($values);}
   $after=DB::table('risk_kri_indicators')->where('id',$id)->first();
   DB::table('risk_kri_changes')->insert(['indicator_id'=>$id,'actor_id'=>$actor,'actor_type'=>$type,'action'=>$before?'updated':'created','before'=>$before?json_encode($before):null,'after'=>json_encode($after),'reason'=>$reason,'created_at'=>now()]);return $id;
  });}catch(\Illuminate\Database\QueryException $error){if(in_array((string)$error->getCode(),['23000','23505'],true))throw ValidationException::withMessages(['name'=>'An indicator with this name already exists for the risk.']);throw $error;}
 }
}
