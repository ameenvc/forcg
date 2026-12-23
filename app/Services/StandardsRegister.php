<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class StandardsRegister
{
 public function catalog():array{return config('governance_templates.standards',[]);}
 public function framework($standard):?array{return $this->catalog()[trim((string)($standard->code??'')).':'.trim((string)($standard->edition??''))]??null;}
 public function moduleCoverage(?string $code = null): array
 {
  $mapping = config('standards_module_coverage');
  if (!is_array($mapping)) {
   $file = config_path('standards_module_coverage.php');
   $mapping = is_file($file) ? require $file : [];
   config(['standards_module_coverage' => $mapping]);
  }
  $coverage = $mapping['themes'] ?? [];
  $specialized = $mapping['families'] ?? [];
  $coverage['operations'] = array_values(array_unique(array_merge(
   $coverage['operations'] ?? [], $specialized[strtoupper(trim((string) $code))] ?? []
  )));

  return $coverage;
 }

 public function scopeTitles(): array
 {
  $titles = [];
  foreach (app(StandardsCatalogue::class)->entries() as $entry) {
   $titles[strtoupper($entry[1]).':'.$entry[2]] = $entry[3];
  }

  return $titles;
 }
 public function ready():bool{return Schema::hasTable('standard_profiles');}
 public function all(){if(!$this->ready())return DB::table('standards')->orderBy('name')->get();return DB::table('standards as s')->leftJoin('standard_profiles as p','p.standard_id','=','s.id')->select('s.*','p.code','p.edition','p.status','p.subscribed','p.applicable','p.amendments','p.scope','p.sites','p.departments','p.clauses')->orderBy('s.name')->get();}
 public function choices(array $historical = [])
 {
  $standards = $this->all();
  $catalogue = app(StandardsCatalogue::class);
  $choices = $catalogue->registerRows($standards, $catalogue->entries())->pluck('saved')->filter(function ($standard) {
   return !empty($standard->applicable);
  })->values();
  $retained = $standards->whereIn('name', $historical)->whereNotIn('id', $choices->pluck('id'));

  return $choices->concat($retained)->values();
 }
 public function validateNames(array $names,array $historical=[]){$allowed=$this->choices($historical)->pluck('name')->all();foreach($names as $name)if(!in_array($name,$allowed,true))throw ValidationException::withMessages(['scope'=>'Choose applicable standards from the central Standards Register. Historical selections may be retained when editing their original record.']);}
}
