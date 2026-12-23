<?php
namespace App\Services;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Shared identity matching for assignment lists and their existing action guards. */
class AuditAssignment
{
 private function actor(){return Auth::guard('admin')->check()?Auth::guard('admin')->user():Auth::user();}
 private function compact($value):string{return mb_strtolower(preg_replace('/\s+/u','',trim((string)$value)));}
 private function tokens($value):array{return array_values(array_filter(array_map([$this,'compact'],preg_split('/[,;\r\n]+/',(string)$value))));}
 private function sql($field):string{return "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(".$field.",''),';',','),CHAR(10),','),CHAR(13),','),CHAR(9),''),' ',''))";}
 private function listSql($field):string{$sql=$this->sql($field);return DB::connection()->getDriverName()==='sqlite'?"(',' || ".$sql." || ',')":"CONCAT(',',".$sql.",',')";}
 private function pattern($token):string{return '%,'.str_replace(['!','%','_'],['!!','!%','!_'],$token).',%';}
 private function names():array{
  $actor=$this->actor();if(!$actor||empty($actor->email))return [];$email=$this->compact($actor->email);$key='audit.assignment.names.'.$email;$request=app('request');if($request->attributes->has($key))return $request->attributes->get($key);
  $candidates=array_merge([$actor->name??''],DB::table('users')->whereRaw("LOWER(TRIM(email)) = ?",[$email])->pluck('name')->all());if(Schema::hasTable('auditors'))$candidates=array_merge($candidates,DB::table('auditors')->whereRaw("LOWER(TRIM(email)) = ?",[$email])->pluck('auditorsname')->all());$names=[];
  foreach(array_unique(array_filter($candidates)) as $name){$token=$this->compact($name);if(!$token)continue;
   // Never resolve a shared display name to the wrong account or roster entry.
   $users=DB::table('users')->whereRaw($this->sql('name').' = ?',[$token])->pluck('email')->map(function($v){return $this->compact($v);})->unique();
   if($users->contains(function($v)use($email){return $v!==$email;})||$users->count()>1)continue;
   if(Schema::hasTable('auditors')){$roster=DB::table('auditors')->whereRaw($this->sql('auditorsname').' = ?',[$token])->pluck('email')->map(function($v){return $this->compact($v);})->unique();if($roster->contains(function($v)use($email){return $v!==$email;}))continue;}
   $names[]=$token;
  }$request->attributes->set($key,$names);return $names;
 }
 public function matches($record):bool{
  $actor=$this->actor();if(!$actor||empty($actor->email))return false;$emails=$this->tokens($record->email??'');if($emails)return in_array($this->compact($actor->email),$emails,true);
  return (bool)array_intersect($this->tokens($record->auditors??''),$this->names());
 }
 public function scope($query){
  $actor=$this->actor();if(!$actor||empty($actor->email))return $query->whereRaw('1=0');$email=$this->compact($actor->email);$names=$this->names();
  return $query->where(function($q)use($email,$names){$q->whereRaw($this->listSql('audit.email')." LIKE ? ESCAPE '!'",[$this->pattern($email)]);if($names)$q->orWhere(function($legacy)use($names){$legacy->whereRaw("REPLACE(".$this->sql('audit.email').",',','') = ''")->where(function($people)use($names){foreach($names as $name)$people->orWhereRaw($this->listSql('audit.auditors')." LIKE ? ESCAPE '!'",[$this->pattern($name)]);});});});
 }
}
