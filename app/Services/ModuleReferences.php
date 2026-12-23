<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Risk;
class ModuleReferences
{
 private function prefix($name,$fallback){$value=preg_replace('/[^A-Za-z0-9]/','',Str::ascii((string)$name));return strtoupper(substr($value?:$fallback,0,3));}
 public function risk($group): array{
  if(app(PermanentModuleReferences::class)->ready('risk'))return app(PermanentModuleReferences::class)->next('risk');
  $prefix=$this->prefix($group,'RSK');$count=(int)Risk::withTrashed()->where('riskgroup',$group)->max(DB::raw('CAST(count AS DECIMAL(20,0))'))+1;
  while(Risk::withTrashed()->where('grp_id',$prefix.$count)->exists())$count++;
  return [$count,$prefix.$count];
 }
 public function objective($department,$year,$sourceId=null): array{
  if(app(PermanentModuleReferences::class)->ready('objective'))return app(PermanentModuleReferences::class)->objective($year,$sourceId);
  $year=$year??(int)date('Y');
  $record=DB::table('departments')->where('id',$department)->first();$prefix=$this->prefix($record->code??$record->departmentname??'OBJ','OBJ');$suffix='/'.substr((string)$year,-2);
  $count=(int)DB::table('objectives')->where('objective_id','like',$prefix.'%'.$suffix)->max(DB::raw('CAST(count AS DECIMAL(20,0))'))+1;
  while(DB::table('objectives')->where('objective_id',$prefix.$count.$suffix)->exists())$count++;
  return [$count,$prefix.$count.$suffix];
 }
}
