<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** Shared atomic schedule writer; callers retain their own permissions and input validation. */
class AuditScheduleWriter
{
 public function create(array $data,array $links=[],bool $skipExistingYear=false){
  return DB::transaction(function()use($data,$links,$skipExistingYear){
   $counter=Schema::hasTable('mishal_action_counters')?DB::table('mishal_action_counters')->where('key','audit')->lockForUpdate()->first():null;
   $department=DB::table('departments')->where('id',$data['department'])->lockForUpdate()->first();abort_unless($department,422,'Choose an existing department.');
   $year=(int)substr($data['date'],0,4);
   if($skipExistingYear){
    abort_unless((int)($department->is_active??0)===1,422,'The department is no longer active. Reload the plan.');
    $coverage=DB::table('audit')->where('department',$department->id)->where('year',$year);if(Schema::hasColumn('audit','archived'))$coverage->where(function($query){$query->whereNull('archived')->orWhere('archived','!=','YES');});
    // Locking read follows the same counter -> department order as every writer.
    if($coverage->lockForUpdate()->first())return null;
   }
   $query=DB::table('audit')->where('department',$department->id)->where('year',$year);
   $number=(int)$query->max(DB::raw('CAST(count AS DECIMAL(20,0))'))+1;
   $prefix=strtoupper(substr(preg_replace('/[^a-z0-9]/i','',(string)($department->code??'AUD'))?:'AUD',0,3));
   do{$reference=$prefix.$number.'/'.substr((string)$year,-2);if(!DB::table('audit')->where('aud_id',$reference)->exists())break;$number++;}while(true);
   $data['count']=$number;$data['aud_id']=$reference;$data['year']=$year;
   $id=DB::table('audit')->insertGetId($data,'id');
   DB::table('audit')->where('id',$id)->update(['aud_id'=>\App\Services\AuditPresentation::auditReference((object)['id'=>$id])]);
   if($counter)DB::table('mishal_action_counters')->where('key','audit')->update(['number'=>$counter->number+1]);
   foreach(['division'=>'audit_schedule_divisions','area'=>'audit_schedule_areas','checklist'=>'audit_schedule_checklists'] as $key=>$table){foreach(array_unique($links[$key]??[]) as $value){DB::table($table)->insert(['audit_id'=>$id,$key.'_id'=>$value,'created_at'=>now(),'updated_at'=>now()]);}}
   return DB::table('audit')->where('id',$id)->first();
  });
 }
}
