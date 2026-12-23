<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ObjectiveCycleService
{
    private $columns;
    private $cycleBounds = [];

    public function columns(): array
    {
        if($this->columns===null)$this->columns=Schema::getColumnListing('objectives');
        return $this->columns;
    }

    public function ready(): bool
    {
        return count(array_intersect(['objective_series_key','objective_cycle_year','objective_lifecycle','objective_carry_forward','objective_carry_note'],$this->columns()))===5;
    }

    public function bounds(?int $year=null): array
    {
        $month = max(1, min(12, (int) config('objective_cycles.start_month', 1)));
        $timezone = config('app.timezone');
        if ($year === null) {
            $today = Carbon::now($timezone);
            $year = $today->month < $month ? $today->year - 1 : $today->year;
        }
        $key = $timezone.':'.$month.':'.$year;
        if (!isset($this->cycleBounds[$key])) {
            $start = Carbon::create($year, $month, 1, 0, 0, 0, $timezone);
            $this->cycleBounds[$key] = [
                'year' => $year, 'start' => $start->toDateString(),
                'end' => $start->copy()->addYear()->subDay()->toDateString(),
                'label' => $month === 1 ? (string) $year : $year.'/'.($year + 1),
            ];
        }
        return $this->cycleBounds[$key];
    }

    public function date($raw): ?string
    {
        if(!$raw)return null;
        foreach(['Y-m-d','Y-m-d H:i:s','d-m-Y','d-m-Y H:i:s','d-m-Y h:i:s A'] as $format){
            $date=\DateTimeImmutable::createFromFormat('!'.$format,trim((string)$raw));
            if($date && $date->format($format)===trim((string)$raw))return $date->format('Y-m-d');
        }
        return null;
    }

    public function yearForDate($date): ?int
    {
        $date=$this->date($date);if(!$date)return null;
        $month=max(1,min(12,(int)config('objective_cycles.start_month',1)));
        return (int)substr($date,0,4)-((int)substr($date,5,2)<$month?1:0);
    }

    public function root($record,$records): int
    {
        $seen=[];$node=$record;
        while(!empty($node->parents_id)){
            if(!empty($node->objective_series_key))break;
            if(isset($seen[$node->Oid]))return (int)$record->Oid;
            $seen[$node->Oid]=true;$parent=$records->get($node->parents_id);
            if(!$parent || (string)$parent->department!==(string)$record->department)break;
            $node=$parent;
        }
        return (int)$node->Oid;
    }

    public function describe($record): array
    {
        $cycle=$this->bounds();$year=$record->objective_cycle_year??null;
        $year=is_numeric($year)&&(int)$year>=1900&&(int)$year<=9998?(int)$year:null;
        $start=$this->date($record->fromdate??null);$end=$this->date($record->todate??null);
        $target=$this->date($record->tardate??null);
        $state=$record->objective_lifecycle??'open';
        if(($record->status??'')==='Closed')$state='archived';
        $period='unclassified';$known=false;$reportYear=null;$single=false;
        if($year!==null){$b=$this->bounds($year);$start=$b['start'];$end=$b['end'];$single=true;}
        elseif($start && $end && $start<=$end){$single=$this->yearForDate($start)===$this->yearForDate($end);}
        elseif(!$start && !$end && $target){$b=$this->bounds($this->yearForDate($target));$start=$b['start'];$end=$b['end'];$single=true;}
        else {$start=null;$end=null;}
        if($start && $end){
            $known=true;
            $period=$start>$cycle['end']?'upcoming':($end<$cycle['start']?'historical':'current');
            $reportYear=$period==='current'?$cycle['year']:($period==='upcoming'?$this->yearForDate($start):$this->yearForDate($end));
        }
        $carried=false;
        if($state==='archived')$period='historical';
        elseif($state==='open' && !empty($record->objective_carry_forward) && $period==='historical'){$period='current';$carried=true;}
        // Completing an old record never makes it current; completed current-cycle records remain visible.
        $recordYear=$year??($single&&$start?$this->yearForDate($start):null);
        return ['period'=>$period,'year'=>$recordYear,'label'=>$recordYear!==null?$this->bounds($recordYear)['label']:($known?'Date-based / multi-year':'Cycle not set'),'source'=>$year!==null?'Assigned cycle':($known?'From recorded dates':'Dates required'),'start'=>$start,'end'=>$end,'lifecycle'=>$state,'carried'=>$carried,'report_year'=>$reportYear,'single_cycle'=>$single,'explicit'=>$year!==null];
    }

    public function catalog($records,array $filters=[]): array
    {
        $records=collect($records)->keyBy('Oid');$entries=[];$familySizes=[];
        foreach($records as $record){
            $root=$this->root($record,$records);$rootRecord=$records->get($root);
            $key=$record->objective_series_key??($rootRecord->objective_series_key??('legacy:'.$root));
            $entries[$record->Oid]=$this->describe($record)+['series'=>$key,'root'=>$root];
            $familySizes[$key]=($familySizes[$key]??0)+1;
        }
        $scope=$filters['period']??(!empty($filters['year'])?'all':'current');
        if ($scope === 'upcoming') {
            $scope = 'current';
        }
        $summary=['current'=>0,'upcoming'=>0,'historical'=>0,'unclassified'=>0,'all'=>0,'unique'=>0,'recurring'=>0,'carried'=>0];$unique=[];$recurring=[];$included=[];$years=[];
        foreach($records as $record){
            $entry=$entries[$record->Oid];
            $entry['recurring']=$familySizes[$entry['series']]>1;
            $entries[$record->Oid]=$entry;
            if(!empty($filters['series']) && $entry['series']!==$filters['series'])continue;
            $summary[$entry['period']]++;$summary['all']++;if($entry['carried'])$summary['carried']++;
            $unique[$entry['series']]=true;if($entry['recurring'])$recurring[$entry['series']]=true;
            if ($entry['year']) $years[$entry['year']] = true;
            if(!empty($filters['year']) && $entry['year']!==(int)$filters['year'])continue;
            $displayPeriod = $entry['period'] === 'upcoming' ? 'current' : $entry['period'];
            if ($scope === 'all' || $scope === $displayPeriod) {
                $included[$record->Oid] = $entry;
            }
        }
        $summary['unique']=count($unique);$summary['recurring']=count($recurring);
        return ['entries'=>$included,'years'=>array_keys($years),'summary'=>$summary,'current'=>$this->bounds(),'scope'=>$scope];
    }

    public function reportMatches($report,array $entry): bool
    {
        if($entry['report_year']===null)return false;
        $year=trim((string)($report->year??''));
        if($year==='')return $entry['single_cycle'] && !$entry['carried'];
        if(!preg_match('/^\d{4}$/',$year))return false;
        // For an explicitly carried record only evidence from the current cycle is current evidence.
        $bounds=$this->bounds($entry['carried']?$this->bounds()['year']:$entry['report_year']);
        return (int)$year>=(int)substr($bounds['start'],0,4) && (int)$year<=(int)substr($bounds['end'],0,4);
    }

    public function ensureSeries($id): string
    {
        $record=DB::table('objectives')->where('Oid',$id)->lockForUpdate()->first();
        abort_unless($record,404);
        if($record->objective_series_key)return $record->objective_series_key;
        $fields=['Oid','department','objective_series_key'];if(in_array('parents_id',$this->columns(),true))$fields[]='parents_id';
        $family=DB::table('objectives')->get($fields)->keyBy('Oid');$root=$this->root($record,$family);
        $rootRecord=DB::table('objectives')->where('Oid',$root)->lockForUpdate()->first();
        $key=$rootRecord->objective_series_key?:(string)Str::uuid();
        DB::table('objectives')->whereIn('Oid',[$root,$id])->whereNull('objective_series_key')->update(['objective_series_key'=>$key]);
        app(ModuleRegisterIndex::class)->refreshObjectiveSeries([(int)$root,(int)$id],['legacy:'.$root,$key]);
        return DB::table('objectives')->where('Oid',$id)->value('objective_series_key');
    }

    public function mayManage($record): bool
    {
        $user=\Illuminate\Support\Facades\Auth::user();if(!$user)return false;
        if(\Illuminate\Support\Facades\Auth::guard('admin')->check() || \Illuminate\Support\Facades\Gate::allows('edit-objective'))return true;
        if(!empty($record->new_postedby) && (string)$record->new_postedby===(string)$user->id)return true;
        if(empty($record->new_postedby) && !empty($record->postedby) && (string)$record->postedby===(string)$user->employeeid)return true;
        return count(array_intersect(array_map('trim',explode(',',(string)($record->responsibility??''))),[(string)$user->email,(string)$user->name]))>0;
    }

    public function annualConflict(string $series,int $year,$except=null): bool
    {
        $query=DB::table('objectives')->where('objective_series_key',$series);
        if(app(PermanentModuleReferences::class)->ready('objective')){$base=DB::table('objectives')->where('objective_series_key',$series)->value('objective_reference');if($base)$query=DB::table('objectives')->where(function($q)use($series,$base){$q->where('objective_series_key',$series)->orWhere('objective_reference',$base);});}
        if($except!==null)$query->where('Oid','<>',$except);
        foreach($query->get() as $record)if($this->describe($record)['year']===$year)return true;
        return false;
    }

    public function validateCreation($request,$sourceId=null): void
    {
        if($sourceId!==null){if($request->has('id'))$request->validate(['id'=>'required|integer|min:1']);if($sourceId<1)throw \Illuminate\Validation\ValidationException::withMessages(['id'=>'Choose an existing objective to repeat.']);abort_unless(DB::table('objectives')->where('Oid',$sourceId)->exists(),404);}
        if(!$this->ready())return;
        if($sourceId!==null)$request->merge(['cycle_tracking'=>'annual']);
        $request->validate(['cycle_tracking'=>'nullable|in:dated,annual','objective_cycle_year'=>'required_if:cycle_tracking,annual|nullable|integer|between:1900,9998']);
        if($sourceId){
            $parent=DB::table('objectives')->where('Oid',(int)$sourceId)->first();abort_unless($parent,404);
            if($parent->objective_series_key && $this->annualConflict($parent->objective_series_key,(int)$request->input('objective_cycle_year'))){
                throw \Illuminate\Validation\ValidationException::withMessages(['objective_cycle_year'=>'This series already has a record for that cycle. Open the existing record or choose another cycle.']);
            }
        }
    }

    public function insertRecord(array $data,$request,$sourceId=null)
    {
        if(app(PermanentModuleReferences::class)->ready('objective'))$data['objective_reference']=app(PermanentModuleReferences::class)->base($data['objective_id']);
        $measurement=app(\App\Services\ObjectiveMeasurement::class);if($measurement->ready())$data['measurement_config']=json_encode($measurement->requestConfig($request));
        try {
            return DB::transaction(function () use ($data, $request, $sourceId) {
                $id = DB::table('objectives')->insertGetId(array_merge($data, $this->creationData($request, $sourceId)), 'Oid');
                if (auth()->id() && Schema::hasTable('module_workflow_events')) {
                    DB::table('module_workflow_events')->insert([
                        'module' => 'objectives', 'record_id' => $id, 'action' => 'objective_created',
                        'actor_type' => auth()->getDefaultDriver() === 'admin' ? 'admin' : 'user',
                        'actor_id' => auth()->id(), 'changes' => '{}', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                $request->attributes->set('module_saved', true);
                return $id;
            });
        }catch(\Illuminate\Database\QueryException $exception){
            if(strpos($exception->getMessage(),'objective_series_cycle_unique')!==false || strpos($exception->getMessage(),'objectives.objective_series_key, objectives.objective_cycle_year')!==false)throw \Illuminate\Validation\ValidationException::withMessages(['objective_cycle_year'=>'This series already has a record for that cycle.']);
            throw $exception;
        }
    }

    public function creationData($request,$sourceId=null): array
    {
        if(!$this->ready())return [];
        $year=$request->input('cycle_tracking')==='annual'?(int)$request->input('objective_cycle_year'):null;
        $key=$sourceId?$this->ensureSeries($sourceId):(string)Str::uuid();
        if($sourceId && $year!==null && $this->annualConflict($key,$year))throw \Illuminate\Validation\ValidationException::withMessages(['objective_cycle_year'=>'This series already has a record for that cycle.']);
        return ['objective_series_key'=>$key,'objective_cycle_year'=>$year,'objective_lifecycle'=>'open','objective_carry_forward'=>false,'objective_carry_note'=>null];
    }
}
