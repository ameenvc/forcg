<?php
namespace App\Services;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class ObjectiveMeasurement
{
 const METHODS=['increase'=>'Increase · higher is better','decrease'=>'Decrease · lower is better','range'=>'Maintain within a range','milestone'=>'Complete a milestone','yes_no'=>'Yes / no'];
 public function ready(){return Schema::hasColumn('objectives','measurement_config')&&Schema::hasColumn('objreport','measurement_snapshot');}
 public function config($r){$raw=$r->measurement_config??null;$data=is_string($raw)?json_decode($raw,true):[];return is_array($data)?$data:[];}
 public function prepare($request,$creating=false){
  $request->validate(['nature'=>'required|string|in:increase,decrease,range,milestone,yes_no']);
  if(is_numeric($request->input('baseline')))$request->merge(['baseline'=>(string)$request->input('baseline')]);
  $method=$request->input('nature');if(!in_array($method,['range','milestone','yes_no'],true)){if(isset(self::METHODS[$method]))$this->protectReportedMethod($request,$creating);return;}
  if(!$this->ready())throw ValidationException::withMessages(['nature'=>'The new measurement methods need the application migration.']);
  $rules=['nature'=>'required|in:range,milestone,yes_no'];if($method!=='range')$rules['baseline']='nullable|in:0,1';
  if($method==='range')$rules['baseline']='nullable|numeric';
  if($method==='range')$rules+=['range_lower'=>'required|numeric','range_upper'=>'required|numeric|gte:range_lower'];
  if($method==='milestone')$rules+=['completion_criteria'=>'required|string|min:10|max:4000'];
  if($method==='yes_no')$rules+=['desired_answer'=>'required|in:0,1'];
  $request->validate($rules);
  foreach(['range_lower','range_upper'] as $key)if($method==='range'&&!is_finite((float)$request->input($key)))throw ValidationException::withMessages([$key=>'Enter a finite limit.']);
  $target=$method==='range'?$request->input('range_upper'):($method==='milestone'?'1':$request->input('desired_answer'));
  $request->merge(['otarget'=>$target,'target'=>$target]);
  if($method!=='range')$request->merge(['unit'=>'3','otherunit'=>null]);
  $this->protectReportedMethod($request,$creating);
 }
 private function protectReportedMethod($request,$creating){
  if($creating||!Schema::hasTable('objectives')||!Schema::hasTable('objreport'))return;
  $id=$request->input('id')??$request->input('Oid')??$request->input('posted');if(!$id)return;
  $record=\Illuminate\Support\Facades\DB::table('objectives')->where('Oid',$id)->first();if(!$record)return;
  if(!\Illuminate\Support\Facades\DB::table('objreport')->where('Oid',$id)->whereNotNull('achieved')->whereRaw("TRIM(CAST(achieved AS CHAR)) <> ''")->exists())return;
  $method=$request->input('nature');$old=$this->config($record);$new=$this->requestConfig($request);$changed=isset(self::METHODS[$record->target_nature])?$method!==$record->target_nature:in_array($method,['range','milestone','yes_no']);
  if($request->filled('unit')&&!empty($record->unit))$changed=$changed||app(ObjectiveUnit::class)->fromRequest($request)!==$record->unit;
  foreach($method==='range'?['lower','upper']:($method==='milestone'?['completion_criteria']:($method==='yes_no'?['desired']:[])) as $key)$changed=$changed||(in_array($key,['lower','upper'])?(float)($old[$key]??0)!==(float)($new[$key]??0):(string)($old[$key]??'')!==(string)($new[$key]??''));
  if($changed)throw ValidationException::withMessages(['nature'=>'Results already exist. Use Repeat for another cycle to change the measurement method, unit, range or completion criteria.']);
 }
 public function requestConfig($request){$m=$request->input('nature');return ['method'=>$m]+($m==='range'?['lower'=>(string)$request->input('range_lower'),'upper'=>(string)$request->input('range_upper')]:($m==='milestone'?['completion_criteria'=>$request->input('completion_criteria')]:($m==='yes_no'?['desired'=>(string)$request->input('desired_answer')]:[])));}
 public function snapshot($objective){return ['version'=>1,'method'=>$objective->target_nature,'unit'=>$objective->unit,'config'=>$this->config($objective)];}
 public function spec($objective,$report=null){
  $raw=$report->measurement_snapshot??null;$snapshot=is_string($raw)?json_decode($raw,true):null;
  if(is_array($snapshot)&&isset($snapshot['method']))return $snapshot;
  return ['method'=>$objective->target_nature??null,'unit'=>$objective->unit??'','config'=>$this->config($objective),'legacy'=>true];
 }
 public function outcome($o,$r){
  if(!$r||$r->achieved===null||$r->achieved===''||!is_numeric($r->achieved))return 'unreported';
  $s=$this->spec($o,$r);$m=$s['method'];$a=(float)$r->achieved;$t=is_numeric($r->target??null)?(float)$r->target:null;
  if(!is_finite($a)||!is_string($m)||!isset(self::METHODS[$m]))return 'criteria';
  if(in_array($m,['range','milestone','yes_no'])&&!empty($s['legacy']))return 'criteria';
  if($m==='range'){$c=$s['config'];if(!isset($c['lower'],$c['upper'])||!is_numeric($c['lower'])||!is_numeric($c['upper']))return 'criteria';return $a>=(float)$c['lower']&&$a<=(float)$c['upper']?'met':'below';}
  if($t===null)return 'criteria';
  if(in_array($m,['milestone','yes_no'])){if(!in_array($a,[0.0,1.0],true)||!in_array($t,[0.0,1.0],true))return 'criteria';return $a===$t?'met':'below';}
  return ($m==='increase'?$a>=$t:$a<=$t)?'met':'below';
 }
 public function target($o,$r=null){$s=$this->spec($o,$r);$m=$s['method'];$v=$r?$r->target:($o->otarget??null);if($r&&!empty($s['legacy'])&&in_array($m,['range','milestone','yes_no']))return $v;if($m==='range')return isset($s['config']['lower'],$s['config']['upper'])?$s['config']['lower'].' – '.$s['config']['upper']:'Range not defined';if($m==='milestone')return 'Completed';if($m==='yes_no')return (string)$v==='0'?'No':'Yes';return $v;}
 public function exportTarget($o){$label=$this->target($o);$method=$o->target_nature??null;$config=$this->config($o);if($method==='range')return $label.' (inclusive)';if($method==='milestone')return $label.' — '.($config['completion_criteria']??'Criteria not recorded');if($method==='yes_no')return $label.' (desired answer)';return $label;}
 public function actual($o,$r){$v=$r->achieved??null;if($v===null||$v==='')return null;$s=$this->spec($o,$r);$m=$s['method'];if(!empty($s['legacy'])&&in_array($m,['range','milestone','yes_no']))return $v;if($m==='milestone')return (string)$v==='1'?'Completed':((string)$v==='0'?'Not completed':$v);if($m==='yes_no')return (string)$v==='1'?'Yes':((string)$v==='0'?'No':$v);return $v;}
 public function validateResults($o,$values){if(!in_array($o->target_nature,['milestone','yes_no']))return;foreach($values as $i=>$v)if($v!==null&&$v!==''&&!in_array((string)$v,['0','1'],true))throw ValidationException::withMessages(['achieved.'.$i=>'Choose a yes/no or completion result.']);}
}
