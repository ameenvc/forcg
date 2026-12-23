<?php
namespace App\Services\Mishal;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
class ActionFields
{
 public static function field($key,$label,$type='text',$options=[],$required=true,$extra=[]){return array_merge(compact('key','label','type','options','required'),['max'=>4000],$extra);}
 public static function options($values){$out=[];foreach($values as $value=>$label)$out[]=['value'=>(string)$value,'label'=>(string)$label];return $out;}
 public static function validate(array $fields,array $schema,bool $complete=false):array{
  $data=[];$rules=[];foreach($schema as $field){$key=$field['key'];$value=$fields[$key]??($field['type']==='multi'?[]:'');if($value===null)$value=$field['type']==='multi'?[]:'';$data[$key]=$value;
   $rules[$key]=[$complete&&$field['required']?'required':'nullable'];
   if($field['type']==='multi'){$rules[$key][]='array';$rules[$key][]='max:100';$rules[$key.'.*']=[Rule::in(array_column($field['options'],'value'))];}
   elseif($field['type']==='select')$rules[$key][]=Rule::in(array_column($field['options'],'value'));
   elseif($field['type']==='date')$rules[$key][]='date_format:Y-m-d';
   elseif($field['type']==='time')$rules[$key][]='date_format:H:i';
   elseif($field['type']==='number'){$rules[$key][]='numeric';$rules[$key][]=function($a,$v,$fail){if(!is_finite((float)$v))$fail('Enter a finite number.');};}
   else{$rules[$key][]='string';$rules[$key][]='max:'.($field['max']??4000);}
  }
  Validator::make($data,$rules,[],array_column($schema,'label','key'))->validate();return $data;
 }
 public static function missing(array $fields,array $schema):array{return array_values(array_filter($schema,function($field)use($fields){$v=$fields[$field['key']]??null;return $field['required']&&($v===null||$v===''||$v===[]);}));}
 public static function parseReply(string $message,array $field){
  $text=trim($message);if(in_array($field['type'],['select','multi'])){$selected=[];$parts=$field['type']==='multi'?preg_split('/\s*[,;]\s*/u',$text):[$text];foreach($parts as $part){$matches=array_filter($field['options'],function($option)use($part){return mb_strtolower(trim($option['label']))===mb_strtolower(trim($part))||(string)$option['value']===(string)$part;});if(count($matches)!==1)return null;$selected[]=array_values($matches)[0]['value'];}return $field['type']==='multi'?array_values(array_unique($selected)):($selected[0]??null);}
  if($field['type']==='date'){if(mb_strtolower($text)==='tomorrow')return now()->addDay()->toDateString();return preg_match('/^\d{4}-\d{2}-\d{2}$/',$text)?$text:null;}
  if($field['type']==='time')return preg_match('/^\d{2}:\d{2}$/',$text)?$text:null;
  if($field['type']==='number')return is_numeric($text)?$text:null;
  return mb_substr($text,0,$field['max']??4000);
 }
 public static function groundedPrefill(array $parameters, array $schema, string $message): array
 {
  foreach (['department'=>'departments', 'scheduled_date'=>'start', 'scheduled_time'=>'time', 'duration_hours'=>'hours'] as $alias=>$key) {
   if (!isset($parameters[$key]) && isset($parameters[$alias])) $parameters[$key]=$parameters[$alias];
  }
  if (!isset($parameters['end']) && isset($parameters['scheduled_date'])) $parameters['end']=$parameters['scheduled_date'];
  $result=[];
  foreach ($schema as $field) {
   $key=$field['key'];
   if (!in_array($key,['departments','start','end','time','hours','focus','title','name','description','due_date'],true) || !isset($parameters[$key])) continue;
   $value=$parameters[$key];
   $values=is_array($value)&&$field['type']==='multi'?$value:[$value];
   if (!$values || count($values)>10) continue;
   $resolved=[];
   foreach ($values as $value) {
    if (!is_string($value) && !is_int($value) && !is_float($value)) continue 2;
    $value=trim((string)$value);
    if ($value==='' || mb_strlen($value)>500 || !preg_match('/(?<![\pL\pN])'.preg_quote($value,'/').'(?![\pL\pN])/iu',$message)) continue 2;
    if (in_array($field['type'],['select','multi'],true)) {
     $options=array_values(array_filter($field['options'],fn($option)=>mb_strtolower(trim($option['label']))===mb_strtolower($value)));
     if (count($options)!==1) continue 2;
     $resolved[]=$options[0]['value'];
    } else {
     $parsed=self::parseReply($value,$field);
     if ($parsed===null || ($field['type']==='date' &&
        !checkdate((int)substr($parsed,5,2),(int)substr($parsed,8,2),(int)substr($parsed,0,4)))) continue 2;
     $resolved[]=$parsed;
    }
   }
   $result[$key]=$field['type']==='multi'?array_values(array_unique($resolved)):$resolved[0];
  }
  return $result;
 }

 public static function summary(array $fields,array $schema):array{$rows=[];foreach($schema as $field){$value=$fields[$field['key']]??'';$labels=array_column($field['options'],'label','value');if(is_array($value))$value=implode(', ',array_map(function($v)use($labels){return $labels[$v]??$v;},$value));elseif($field['type']==='select')$value=$labels[$value]??$value;if($value!=='')$rows[]=['label'=>$field['label'],'value'=>(string)$value];}return $rows;}
}
