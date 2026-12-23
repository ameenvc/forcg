<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class ObjectiveInsightsService
{
    const STAGES = ['Review Pending','Reviewed','Rejected','Approved','Resubmit','Closed'];
    public const STAGE_METRICS = [
        'pending-review' => 'Review Pending',
        'pending-approval' => 'Reviewed',
        'needs-changes' => 'Rejected',
        'resubmitted' => 'Resubmit',
        'closed' => 'Closed',
    ];
    public const PERSONAL_METRICS = ['my-overdue', 'my-review', 'my-approval', 'my-open'];
    private $cycles;
    public function __construct(ObjectiveCycleService $cycles){$this->cycles=$cycles;}
    const OUTCOMES = ['met'=>'Target met','below'=>'Target not met','unreported'=>'No reported result','criteria'=>'Criteria incomplete'];

    public function snapshot(array $filters=[],$recordQuery=null): array
    {
        $departments=DB::table('departments')->orderBy('departmentname')->get(['id','departmentname']);
        $query=DB::table('objectives')->whereIn('status',self::STAGES);if($recordQuery)$query->whereIn('Oid',$recordQuery);
        if (!empty($filters['strategy'])) {
            if (in_array('strategic_objective_id',$this->cycles->columns(),true)) $query->where('strategic_objective_id',$filters['strategy']);
            else $query->whereRaw('1 = 0');
        }
        if (($filters['department'] ?? null) === 'unrecorded') {
            $query->where(function ($records) {
                $records->whereNull('department')->orWhereNotIn('department', DB::table('departments')->select('id'));
            });
        } elseif (!empty($filters['department'])) {
            $query->where('department', $filters['department']);
        }
        foreach(['division'=>'division_id','area'=>'area_id'] as $filter=>$column){
            if(!empty($filters[$filter]) && in_array($column,$this->cycles->columns(),true))$query->where($column,$filters[$filter]);
        }
        $base=['Oid','objective_id','objectives','department','status','target_nature','tardate','report_update_date','unit','otarget'];
        $optional=array_intersect(['strategic_objective_id','legacy_reference','objective_reference','measurement_config','responsibility','fromdate','todate','parents_id','objective_series_key','objective_cycle_year','objective_lifecycle','objective_carry_forward','objective_carry_note','frequency','created_at','reviewed_at','approved_at','reviewers','approver','new_reviewedby','reviewed_by','closetype'],$this->cycles->columns());
        $objectives=$query->get(array_merge($base,$optional));
        if(!empty($filters['owner'])){
            $owner=\App\User::find($filters['owner']);
            $tokens=$owner?[(string)$owner->id,(string)$owner->email,(string)$owner->name]:[];
            $objectives=$objectives->filter(function($objective)use($tokens){return count(array_intersect(array_map('trim',explode(',',(string)($objective->responsibility??''))),$tokens))>0;})->values();
        }
        // Retain period rows until their cycle has been checked; a report from another year is not current evidence.
        $catalog=$this->cycles->catalog($objectives,$filters);$ids=array_keys($catalog['entries']);
        $reports=empty($ids)?collect():DB::table('objreport')->whereIntegerInRaw('Oid', $ids)->whereNotNull('achieved')->get(array_merge(['slno','Oid','target','achieved','state','frequency','quarter','year'],\Illuminate\Support\Facades\Schema::hasColumn('objreport','measurement_snapshot')?['measurement_snapshot']:[]));
        return $this->build($departments,$objectives,$reports,$filters,$catalog);
    }

    public function build($departments,$objectives,$reports,array $filters=[],?array $catalog=null): array
    {
        $catalog=$catalog??$this->cycles->catalog($objectives,$filters);
        $analysis = app(ObjectiveAnalysisMetrics::class);
        $today = today('Asia/Riyadh');
        $personalWork = app(ModuleWorkflowAccess::class)->objectivePersonalWork($today->toDateString());
        $periods = app(ObjectiveReportingPeriod::class);
        $eligibleReports = collect($reports)->filter(function ($report) use ($catalog) {
            return isset($catalog['entries'][$report->Oid])
                && $report->achieved !== null && trim((string) $report->achieved) !== ''
                && $this->cycles->reportMatches($report, $catalog['entries'][$report->Oid]);
        })->sortByDesc(fn ($report) => $periods->key($report));
        $latest = $eligibleReports->unique('Oid')->keyBy('Oid');
        $includeAnalysis = !empty($filters['include_analysis']);
        $reportsByObjective = ($includeAnalysis || ($filters['metric'] ?? null) === 'report-overdue')
            ? $eligibleReports->groupBy('Oid') : null;
        $resubmissions = collect();
        if ($includeAnalysis && \Illuminate\Support\Facades\Schema::hasTable('module_workflow_events')) {
            $pending = $objectives->filter(fn ($record) => isset($catalog['entries'][$record->Oid])
                && in_array($record->status, ['Review Pending', 'Resubmit'], true))->pluck('Oid');
            $resubmissions = DB::table('module_workflow_events')->where('module', 'objectives')
                ->whereIn('action', ['resubmitobjectives', 'objective_resubmitted'])
                ->whereIntegerInRaw('record_id', $pending->all())->groupBy('record_id')
                ->selectRaw('record_id, MAX(created_at) AS submitted_at')->pluck('submitted_at', 'record_id');
        }
        $totals=['total'=>0,'approved'=>0,'pending'=>0,'changes'=>0,'reported'=>0,'met'=>0,'below'=>0,'unreported'=>0,'criteria'=>0];
        $stages=array_fill_keys(self::STAGES,0);$groups=[];$rows=[];$byCycle=[];
        $lastReport = null;
        $hasReports = false;
        foreach($departments as $department)$groups[(string)$department->id]=['id'=>$department->id,'name'=>$department->departmentname,'last_update'=>null,'last_report'=>null,'has_reports'=>false,'counts'=>$totals];
        foreach($objectives as $objective){
            if(!in_array($objective->status,self::STAGES,true)||!isset($catalog['entries'][$objective->Oid]))continue;
            $entry=$catalog['entries'][$objective->Oid];
            $report=$latest->get($objective->Oid);$outcome='awaiting';
            $numeric=$report && $this->numeric($report->achieved);
            if($objective->status==='Approved'){
                if(!$numeric)$outcome='unreported';
                else $outcome=app(ObjectiveMeasurement::class)->outcome($objective,$report);
            }
            $key=(string)$objective->department;
            if (!isset($groups[$key])) $key = '_unassigned';
            if(!isset($groups[$key]))$groups[$key]=['id'=>null,'name'=>'Department not recorded','last_update'=>null,'last_report'=>null,'has_reports'=>false,'counts'=>array_fill_keys(array_keys($totals),0)];
            $flags=['total'];
            if($objective->status==='Approved'){$flags[]='approved';$flags[]=$outcome;if($numeric)$flags[]='reported';}
            if(in_array($objective->status,['Review Pending','Reviewed'],true))$flags[]='pending';
            if(in_array($objective->status,['Rejected','Resubmit'],true))$flags[]='changes';
            $cycleKey=$entry['label'];if(!isset($byCycle[$cycleKey]))$byCycle[$cycleKey]=['label'=>$cycleKey,'year'=>$entry['year']??0,'carried'=>0,'counts'=>array_fill_keys(array_keys($totals),0)];if($entry['carried'])$byCycle[$cycleKey]['carried']++;
            foreach($flags as $flag){$totals[$flag]++;$groups[$key]['counts'][$flag]++;$byCycle[$cycleKey]['counts'][$flag]++;}
            $stages[$objective->status]++;
            $date=$this->date($objective->report_update_date);
            if($date && (!$groups[$key]['last_update'] || $date>$groups[$key]['last_update']))$groups[$key]['last_update']=$date;
            if ($numeric) {
                $hasReports = $groups[$key]['has_reports'] = true;
                if ($date && (!$groups[$key]['last_report'] || $date > $groups[$key]['last_report'])) {
                    $groups[$key]['last_report'] = $date;
                }
                if ($date && (!$lastReport || $date > $lastReport)) $lastReport = $date;
            }
            $missedReport = $reportsByObjective !== null && $objective->status === 'Approved'
                ? $analysis->missedPeriod($objective, $entry, $reportsByObjective->get($objective->Oid, collect()), $today) : null;
            $waitingSince = null;
            if ($includeAnalysis && $objective->status === 'Reviewed') {
                $reviews = array_map([$this->cycles, 'date'], explode(',', (string) ($objective->reviewed_at ?? '')));
                $waitingSince = max(array_merge([null], $reviews));
            } elseif ($includeAnalysis && in_array($objective->status, ['Review Pending', 'Resubmit'], true)) {
                $waitingSince = $this->cycles->date($resubmissions->get($objective->Oid)
                    ?? ($objective->status === 'Review Pending' ? ($objective->created_at ?? null) : null));
            }
            $due = $this->date($objective->tardate);
            $rows[]=['id'=>$objective->Oid,'personal_work'=>$personalWork($objective, $entry, $due),'strategy_id'=>$objective->strategic_objective_id??null,'owner_tokens'=>$objective->responsibility??null,'report_due'=>$missedReport,'waiting_since'=>$waitingSince,'reference'=>$objective->objective_id ?: '#'.$objective->Oid,'legacy_reference'=>$objective->legacy_reference??null,'name'=>$objective->objectives,'department_id'=>$groups[$key]['id'],'department'=>$groups[$key]['name'],'stage'=>$objective->status,'measurement_criteria'=>app(ObjectiveMeasurement::class)->config($objective)['completion_criteria']??null,'measurement_method'=>$report?app(ObjectiveMeasurement::class)->spec($objective,$report)['method']:$objective->target_nature,'outcome'=>$outcome,'outcome_label'=>self::OUTCOMES[$outcome]??'Not assessed','overall_target'=>app(ObjectiveMeasurement::class)->target($objective),'period_target'=>$report?app(ObjectiveMeasurement::class)->target($objective,$report):null,'actual'=>$report?app(ObjectiveMeasurement::class)->actual($objective,$report):null,'period_display'=>$report?app(ObjectiveReportingPeriod::class)->label($report):null,'period'=>$report?trim(implode(' · ',array_filter([$report->year,$report->quarter,$report->state],function($value){return $value!==null && $value!=='';}))):null,'unit'=>$objective->unit==='No sign'?'':$objective->unit,'due'=>$due,'reported'=>$numeric,'cycle'=>$entry,'series'=>$entry['series']];
        }
        $groups=collect(array_values($groups))->sortBy('name')->values();
        $monthlyComparison = !empty($filters['include_monthly_comparison'])
            ? $analysis->comparableMonthlyResults($objectives->keyBy('Oid'), $eligibleReports, $today) : [];
        return ['monthly_comparison'=>$monthlyComparison,'trend'=>$includeAnalysis ? $analysis->trend($objectives->keyBy('Oid'), $eligibleReports) : collect(),'totals'=>$totals,'last_report'=>$lastReport,'has_reports'=>$hasReports,'stages'=>$stages,'departments'=>$groups,'rows'=>collect($rows),'outcomes'=>self::OUTCOMES,'cycle_years'=>$catalog['years'] ?? [],'cycle_summary'=>$catalog['summary'],'cycle_label'=>$catalog['current']['label'],'period'=>$catalog['scope'],'cycle_ready'=>$this->cycles->ready(),'cycles'=>collect(array_values($byCycle))->sortByDesc('year')->values()];
    }

    public function selectRows(array $snapshot, ?string $metric)
    {
        $analysis = app(ObjectiveAnalysisMetrics::class);
        $today = today('Asia/Riyadh');
        $start = $today->toDateString();
        $soon = $today->copy()->addDays(30)->toDateString();

        return $snapshot['rows']->filter(function($row)use($metric,$analysis,$start,$soon){
            if (in_array($metric, ['objective-overdue', 'objective-due-soon', 'report-overdue', 'strategic-unlinked'], true)) {
                if (!$analysis->isCurrent($row)) return false;
                if ($metric === 'strategic-unlinked') return $row['stage'] === 'Approved' && empty($row['strategy_id']);
                if (!$analysis->isOpen($row)) return false;
                if ($metric === 'report-overdue') return !empty($row['report_due']);
                if (empty($row['due'])) return false;
                return $metric === 'objective-overdue' ? $row['due'] < $start : $row['due'] >= $start && $row['due'] <= $soon;
            }
            if(in_array($metric,array_keys(self::OUTCOMES),true))return $row['outcome']===$metric;
            if(isset(self::STAGE_METRICS[$metric]))return $row['stage']===self::STAGE_METRICS[$metric];
            if (in_array($metric, self::PERSONAL_METRICS, true)) return in_array($metric, $row['personal_work'] ?? [], true);
            if (in_array($metric, ['strategic-linked', 'strategic-met'], true)) {
                return $row['stage'] === 'Approved' && (int) ($row['strategy_id'] ?? 0) > 0
                    && ($metric === 'strategic-linked' || $row['outcome'] === 'met');
            }
            if($metric==='approved')return $row['stage']==='Approved';
            if($metric==='unapproved')return $row['stage']!=='Approved';
            if($metric==='pending')return in_array($row['stage'],['Review Pending','Reviewed'],true);
            if($metric==='changes')return in_array($row['stage'],['Rejected','Resubmit'],true);
            if($metric==='attention')return $row['outcome']!=='met' && $row['stage']!=='Closed' && ($row['cycle']['lifecycle']??'open')==='open';
            return true;
        })->values();
    }

    private function numeric($value): bool
    {
        return $value!==null && trim((string)$value)!=='' && is_numeric($value) && is_finite((float)$value);
    }

    private function date($value): ?string
    {
        if(!$value)return null;
        foreach(['Y-m-d H:i:s','Y-m-d','d-m-Y H:i:s','d-m-Y h:i:s A','d-m-Y'] as $format){
            $date=\DateTimeImmutable::createFromFormat('!'.$format,trim((string)$value));
            if($date && $date->format($format)===trim((string)$value))return $date->format('Y-m-d');
        }
        return null;
    }
}
