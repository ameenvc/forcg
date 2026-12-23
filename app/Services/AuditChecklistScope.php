<?php
namespace App\Services;
use App\AuditChecklist;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AuditChecklistScope
{
 public function eligible($audit){
  if(empty($audit->department))return collect();
  $divisions=DB::table('divisions')->where('department_id',$audit->department)->pluck('id')->all();$areas=DB::table('areas')->whereIn('division_id',$divisions)->get();$selectedDivisions=[];$selectedAreas=[];
  if(!empty($audit->division_id))$selectedDivisions[]=(int)$audit->division_id;if(!empty($audit->area_id))$selectedAreas[]=(int)$audit->area_id;
  if(Schema::hasTable('audit_schedule_divisions'))$selectedDivisions=array_merge($selectedDivisions,DB::table('audit_schedule_divisions')->where('audit_id',$audit->id)->pluck('division_id')->all());
  if(Schema::hasTable('audit_schedule_areas'))$selectedAreas=array_merge($selectedAreas,DB::table('audit_schedule_areas')->where('audit_id',$audit->id)->pluck('area_id')->all());
  $selectedDivisions=array_values(array_unique(array_filter(array_map('intval',$selectedDivisions),function($id){return $id>0;})));$selectedAreas=array_values(array_unique(array_filter(array_map('intval',$selectedAreas),function($id){return $id>0;})));
  if($selectedAreas)$selectedDivisions=array_merge($selectedDivisions,$areas->whereIn('id',$selectedAreas)->pluck('division_id')->all());
  $allowedDivisions=$selectedDivisions?array_values(array_intersect($divisions,$selectedDivisions)):$divisions;
  $allowedAreas=$selectedAreas?$areas->whereIn('id',$selectedAreas)->pluck('id')->all():$areas->whereIn('division_id',$allowedDivisions)->pluck('id')->all();
  return AuditChecklist::where(function($q){$q->where('is_deleted',false)->orWhereNull('is_deleted');})->where(function($q)use($audit,$allowedDivisions,$allowedAreas){$q->where(function($department)use($audit){$department->where('department_id',$audit->department)->where(function($v){$v->whereNull('division_id')->orWhere('division_id',0);})->where(function($v){$v->whereNull('area_id')->orWhere('area_id',0);});})->orWhere(function($division)use($allowedDivisions){$division->whereIn('division_id',$allowedDivisions)->where(function($v){$v->whereNull('area_id')->orWhere('area_id',0);});})->orWhereIn('area_id',$allowedAreas);})->withCount('questions')->orderBy('checklist_name')->get();
 }
}
