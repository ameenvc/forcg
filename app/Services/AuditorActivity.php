<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lifetime activity from accessible audit assignments and recorded finding authorship. */
class AuditorActivity
{
 private function key($value):string{return mb_strtolower(preg_replace('/\s+/u','',trim((string)$value)));}
 private function tokens($value):array{return array_values(array_filter(array_map(function($v){return $this->key($v);},preg_split('/[,;\r\n]+/',(string)$value))));}
 public function forAuditors($auditors):array{
  $auditors=collect($auditors);if($auditors->isEmpty())return [];$result=[];$emails=[];$names=[];
  foreach($auditors as $person){$email=$this->key($person->email);$result[$person->id]=['assigned'=>0,'completed'=>0,'open'=>0,'closed'=>0,'findings'=>null];if($email)$emails[$email][]=$person->id;$names[$this->key($person->auditorsname)][]=$person->id;}
  $users=Schema::hasTable('users')?DB::table('users')->whereIn(DB::raw('LOWER(TRIM(email))'),array_keys($emails))->get():collect();
  foreach($users as $user)foreach($emails[$this->key($user->email)]??[] as $id)$names[$this->key($user->name)][]=$id;
  // A name-only legacy assignment must resolve uniquely across the directory and roster.
  $directory=[];if($names){foreach(DB::table('auditors')->get(['auditorsname','email']) as $person)$directory[$this->key($person->auditorsname)][$this->key($person->email)]=true;
   foreach(DB::table('users')->whereIn(DB::raw("LOWER(REPLACE(name,' ',''))"),array_keys($names))->get(['name','email']) as $person)$directory[$this->key($person->name)][$this->key($person->email)]=true;}
  foreach($names as $name=>$ids){$names[$name]=array_values(array_unique($ids));if(count($directory[$name]??[])>1||count($names[$name])!==1)unset($names[$name]);}
  $browse=app(AuditModuleAccess::class)->browse();
  if(Schema::hasTable('audit')){$query=DB::table('audit');if(!$browse)app(AuditAssignment::class)->scope($query);$columns=array_values(array_intersect(['id','email','auditors','status','completed','archived'],Schema::getColumnListing('audit')));
   $query->select($columns)->orderBy('id')->chunkById(500,function($rows)use(&$result,$emails,$names){foreach($rows as $audit){$matches=[];$assigned=$this->tokens($audit->email??'');foreach($assigned as $email)$matches=array_merge($matches,$emails[$email]??[]);if(!$assigned)foreach($this->tokens($audit->auditors??'') as $name)$matches=array_merge($matches,$names[$name]??[]);
    foreach(array_unique($matches) as $id){$result[$id]['assigned']++;if(AuditPresentation::auditCompleted($audit))$result[$id]['completed']++;else $result[$id]['open']++;if(($audit->status??'')==='Permanently closed')$result[$id]['closed']++;}
   }});
  }
  $employeeIds=$users->pluck('employeeid')->filter()->unique()->all();$uniqueEmployees=$employeeIds?DB::table('users')->whereIn('employeeid',$employeeIds)->select('employeeid')->selectRaw('COUNT(*) as matches')->groupBy('employeeid')->get()->where('matches',1)->pluck('employeeid')->all():[];
  $counts=[];if($uniqueEmployees&&Schema::hasTable('issues')&&Schema::hasColumn('issues','category')&&Schema::hasColumn('issues','postedby')){$findings=DB::table('issues')->where('category','Internal Audit')->whereIn('postedby',$uniqueEmployees);if(Schema::hasColumn('issues','deleted_at'))$findings->whereNull('deleted_at');if(!$browse)$findings->whereIn('auditid',app(AuditAssignment::class)->scope(DB::table('audit'))->select('audit.id'));$counts=$findings->select('postedby')->selectRaw('COUNT(*) as total')->groupBy('postedby')->pluck('total','postedby')->all();
   foreach($users->groupBy(function($person){return $this->key($person->email);}) as $email=>$people){if($people->count()!==1)continue;$employee=$people->first()->employeeid;if(!in_array($employee,$uniqueEmployees,true))continue;foreach($emails[$email]??[] as $id)$result[$id]['findings']=(int)($counts[$employee]??0);}
  }
  foreach($result as &$stats)$stats['scope']=$browse?'All recorded audits':'Audits you can access';unset($stats);return $result;
 }
}
