<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Restored historical analysis, scoped by the caller's authorized query. */
class AuditAnalysisCharts
{
    private function chart($id,$title,$labels,$series,$note='',$type='bar')
    {
        return compact('id','title','labels','series','note','type');
    }
    public function schedules($query):array
    {
        $departments=DB::table('departments')->orderBy('departmentname')->pluck('departmentname','id')->all();
        $totals=[];$nc=[];$stages=[];$monthly=[];
        $columns=['audit.department','audit.year','audit.status','audit.date'];
        foreach(['high','moderate','low','planned','completed'] as $column)if(Schema::hasColumn('audit',$column))$columns[]='audit.'.$column;
        foreach((clone $query)->select($columns)->cursor() as $row){
            $year=(string)($row->year?:'Year not recorded');
            $stage=$row->status?:'Stage not recorded';$stages[$stage]=($stages[$stage]??0)+1;
            $date=$this->date($row->date);if($date){$period=$date->format('Y-m');$monthly[$period]=($monthly[$period]??0)+1;}
            if(!isset($totals[$year]))$totals[$year]=['Scheduled'=>0,'Planned'=>0,'Completed'=>0,'Closed'=>0];
            $totals[$year]['Scheduled']++;
            if(strtoupper((string)($row->planned??''))==='YES')$totals[$year]['Planned']++;
            if(strtoupper((string)($row->completed??''))==='YES'||in_array($row->status,['Completed','Permanently closed'],true))$totals[$year]['Completed']++;
            if($row->status==='Permanently closed')$totals[$year]['Closed']++;
            $department=$departments[$row->department]??'Department not recorded';
            if(!isset($nc[$department]))$nc[$department]=['High'=>0,'Moderate'=>0,'Low'=>0];
            foreach(['high'=>'High','moderate'=>'Moderate','low'=>'Low'] as $field=>$label)$nc[$department][$label]+=is_numeric($row->$field??null)?(float)$row->$field:0;
        }
        ksort($totals);ksort($nc);ksort($monthly);
        return [
            $this->chart('audit-stages','Audit workflow distribution',array_keys($stages),[['label'=>'Audits','data'=>array_values($stages)]],'Current recorded stages within the selected scheduled-year population.'),
            $this->chart('audit-monthly','Monthly scheduled workload',array_keys($monthly),[['label'=>'Audits starting','data'=>array_values($monthly)]],'Grouped by recorded start month; months without starts and missing or invalid start dates are excluded.'),
            $this->chart('audit-nc','Recorded NC totals by department',array_keys($nc),$this->series($nc,['High','Moderate','Low']),'Historical High / Moderate / Low counts recorded on audit schedules; these are separate from individual finding records. Missing historical counts are not inferred.'),
            $this->chart('audit-planned-completed','Scheduled, planned and completed audits by year',array_keys($totals),$this->series($totals,['Scheduled','Planned','Completed']),'Scheduled includes every schedule in scope. Planned uses the historical planned flag. Completed includes the historical completion flag, audits awaiting final closure and closed audits.'),
            $this->chart('audit-completed-closed','Completed and closed audits by year',array_keys($totals),$this->series($totals,['Completed','Closed']),'Closed means the final closure stage, rather than checklist answering progress.')
        ];
    }
    private function series($rows,$keys):array
    {
        $series=[];foreach($keys as $key)$series[]=['label'=>$key,'data'=>array_map(function($row)use($key){return $row[$key]??0;},array_values($rows))];return $series;
    }
    private function date($value)
    {
        if(!$value)return null;
        if($value instanceof \DateTimeInterface)return \Carbon\Carbon::instance($value);
        foreach(['Y-m-d H:i:s','Y-m-d H:i:s.u','Y-m-d','d-m-Y h:i:s A','d-m-Y H:i:s','d-m-Y','d/m/Y'] as $format){try{$d=\Carbon\Carbon::createFromFormat('!'.$format,(string)$value);if($d&&$d->format($format)===(string)$value)return $d;}catch(\Throwable $e){}}
        return null;
    }
    public function findings($query, ?array &$overview = null, $ratingQuery = null, ?string $ratingOpenedYear = null):array
    {
        $names=DB::table('departments')->pluck('departmentname','id');$types=DB::table('types')->orderBy('order')->pluck('name','order')->all();$types['unknown']='Type not recorded';
        $aging=array_fill_keys(['Not yet due','1–30 days overdue','31–60 days overdue','61–90 days overdue','Over 90 days overdue','Due date missing'],0);$workflow=[];
        $rows=[];$typeOpen=[];$typeTotal=[];$years=[];$months=[];$closures=[];
        $today = ($overview !== null ? today('Asia/Riyadh') : today())->toDateString();
        $todayDate = Carbon::parse($today);
        if ($overview !== null) {
            $yearStart = $todayDate->copy()->startOfYear();
            $start = $yearStart->toDateString();
            $periods = OverviewPeriods::labels($yearStart, $todayDate, $todayDate);
            $last12 = $todayDate->copy()->subYearNoOverflow()->addDay()->toDateString();
            $closedLast12 = $eligibleClosures = $onTime = 0;
            $durations = $attention = [];
            $ratingNames = array_filter(array_map('trim', array_diff_key($types, ['unknown' => true])));
            $ratedOpen = array_fill_keys(array_values($ratingNames), 0) + ['Unassessed' => 0];
            $ratedOverdue = $ratedOpen;
        }
        $columns=['department','type','status','processstage','impl_status','duedate','created_at'];$hasClosed=Schema::hasColumn('issues','closed');if($hasClosed)$columns[]='closed';
        if ($overview !== null) {
            $columns = array_merge($columns, ['id', 'issueid', 'title', 'responsibility', 'category']);
            if (Schema::hasColumn('issues', 'hod_user')) $columns[] = 'hod_user';
        }
        foreach((clone $query)->select($columns)->cursor() as $row){
            $department=$names[$row->department]??'Department not recorded';$type=$types[$row->type]??'Type not recorded';$closed=in_array($row->status,['closed','closed after due'],true);$open=$row->status==='open';$due=$this->date($row->duedate);
            if(!isset($rows[$department]))$rows[$department]=array_fill_keys(['Open','Overdue','Awaiting actions','0%','25%','50%','75%','100%','Unreported / other','On time','Late','Closure date / due date missing'],0);
            if(!isset($typeOpen[$department])){$typeOpen[$department]=[];$typeTotal[$department]=[];}
            $typeTotal[$department][$type]=($typeTotal[$department][$type]??0)+1;
            if($open){
                $stage=trim((string)$row->processstage)?:'Stage not recorded';$workflow[$stage]=($workflow[$stage]??0)+1;
                if(!$due)$bucket='Due date missing';elseif($due->toDateString()>=$today)$bucket='Not yet due';else{$days=(int)abs($due->startOfDay()->diffInDays($todayDate));$bucket=$days<=30?'1–30 days overdue':($days<=60?'31–60 days overdue':($days<=90?'61–90 days overdue':'Over 90 days overdue'));}$aging[$bucket]++;
                $rows[$department]['Open']++;$typeOpen[$department][$type]=($typeOpen[$department][$type]??0)+1;if($due&&$due->toDateString()<$today)$rows[$department]['Overdue']++;if(in_array($row->processstage,['Awaiting actions','Awaiting Actions','Approved'],true))$rows[$department]['Awaiting actions']++;
                preg_match('/(?:^|[^0-9])(100|75|50|25|0)%/',(string)$row->impl_status,$match);$rows[$department][isset($match[1])?$match[1].'%':'Unreported / other']++;
            }
            $created=$this->date($row instanceof \Illuminate\Database\Eloquent\Model?$row->getRawOriginal('created_at'):$row->created_at);if($created && ($overview === null || $created->toDateString() <= $today)){$year=$created->format('Y');$month=(int)$created->format('n')-1;$years[$year]=($years[$year]??0)+1;$months[$year]=($months[$year]??array_fill(0,12,0));$months[$year][$month]++;}
            $closure=$hasClosed?$this->date($row->closed??null):null;
            if($closed){$timing=$closure&&$due?($closure->toDateString()<=$due->toDateString()?'On time':'Late'):'Closure date / due date missing';$rows[$department][$timing]++;if($closure && ($overview === null || $closure->toDateString() <= $today)){$year=$closure->format('Y');$closures[$year]=$closures[$year]??array_fill(0,12,0);$closures[$year][(int)$closure->format('n')-1]++;}}
            if ($overview !== null) {
                $rating = $ratingNames[$row->type] ?? 'Unassessed';
                if ($open) {
                    $ratedOpen[$rating]++;
                    $dueDate = $due ? $due->toDateString() : null;
                    if ($dueDate && $dueDate < $today) {
                        $ratedOverdue[$rating]++;
                    }
                    if ($dueDate || in_array($row->processstage, ['Actions Proposed', 'Actions Completed', 'Need More Action'], true)) {
                        $attention[] = ['record' => $row, 'due' => $dueDate, 'days' => $dueDate ? (int) $todayDate->diffInDays($due, false) : null];
                        usort($attention, function ($a, $b) {
                            return strcmp($a['due'] ?? '9999-12-31', $b['due'] ?? '9999-12-31')
                                ?: $b['record']->id <=> $a['record']->id;
                        });
                        if (count($attention) > 6) array_pop($attention);
                    }
                }
                if ($closed && $closure && $closure->toDateString() <= $today) {
                    $closureDate = $closure->toDateString();
                    if ($closureDate >= $last12) $closedLast12++;
                    if ($closureDate >= $start) {
                        if ($due) {
                            $eligibleClosures++;
                            if ($closureDate <= $due->toDateString()) $onTime++;
                        }
                        if ($created && $created->toDateString() <= $closureDate) {
                            $durations[] = (int) abs($created->copy()->startOfDay()->diffInDays($closure->copy()->startOfDay()));
                        }
                    }
                }
            }
        }
        ksort($rows);ksort($typeOpen);ksort($typeTotal);ksort($years);ksort($months);ksort($closures);$monthNames=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        $monthly=[];foreach($months as $year=>$values)$monthly[]=['label'=>(string)$year,'data'=>$values];$monthlyClosed=[];foreach($closures as $year=>$values)$monthlyClosed[]=['label'=>(string)$year,'data'=>$values];
        $charts=[
            $this->chart('findings-aging','Open findings: overdue ageing',array_keys($aging),[['label'=>'Open findings','data'=>array_values($aging)]],'Calendar days past the due date as of today. Due today is not overdue; missing dates are shown separately.'),
            $this->chart('findings-workflow','Open findings by workflow stage',array_keys($workflow),[['label'=>'Open findings','data'=>array_values($workflow)]],'Shows where open corrective actions are waiting in the recorded workflow. These are current stages, not a history of transitions.'),
            $this->chart('findings-open-due','Open and overdue findings by department',array_keys($rows),$this->series($rows,['Open','Overdue']),'Overdue is a subset of open findings; due dates before today are overdue.'),
            $this->chart('findings-open-types','Open findings by type and department',array_keys($typeOpen),$this->series($typeOpen,array_values(array_unique($types)))),
            $this->chart('findings-all-types','All findings by type and department',array_keys($typeTotal),$this->series($typeTotal,array_values(array_unique($types)))),
            $this->chart('findings-awaiting','Awaiting actions by department',array_keys($rows),$this->series($rows,['Awaiting actions'])),
            $this->chart('findings-progress','Action implementation progress',array_keys($rows),$this->series($rows,['0%','25%','50%','75%','100%','Unreported / other']),'Open findings only. Reported action implementation is separate from verified final closure.'),
            $this->chart('findings-timing','Closure timing by department',array_keys($rows),$this->series($rows,['On time','Late','Closure date / due date missing']),'Uses the recorded closure date against the due date. Last modification dates are not treated as closure dates.'),
            $this->chart('findings-years','Yearly findings trend',array_keys($years),[['label'=>'Findings created','data'=>array_values($years)]],'Grouped by finding creation year. Undated records remain in department totals.','line'),
            $this->chart('findings-months','Monthly findings trend', $monthNames,$monthly,'One series for each creation year in the selected population.','line'),
            $this->chart('findings-closure-months','Monthly closure trend',$monthNames,$monthlyClosed,'Grouped by recorded closure year and month, within the selected finding population. Records without a closure date cannot be placed on this trend.','line')
        ];
        if ($overview !== null) {
            arsort($workflow);
            $openDepartments = array_filter(array_map(function ($row) { return $row['Open']; }, $rows));
            $overdueDepartments = array_filter(array_map(function ($row) { return $row['Overdue']; }, $rows));
            $ratingSummary = $this->ratingSummary($ratingQuery ?? $query, $ratingOpenedYear, $ratingNames);
            $overviewCharts = $this->overviewCharts($todayDate, $months, $closures, $workflow, $aging, $openDepartments, $overdueDepartments, $ratedOpen, $ratedOverdue, $eligibleClosures, $onTime, $periods);
            $overviewCharts[] = $ratingSummary['ratingChart'];
            $overview = $ratingSummary + [
                'attention' => $attention,
                'closedLast12' => $closedLast12,
                'eligibleClosures' => $eligibleClosures,
                'onTime' => $onTime,
                'medianDays' => collect($durations)->median(),
                'durationCount' => count($durations),
                'periods' => $periods,
                'workflow' => $workflow,
                'openDepartments' => $openDepartments,
                'overdueDepartments' => $overdueDepartments,
                'charts' => $overviewCharts,
            ];
        }
        return $charts;
    }
    public function ratingSummary($query, ?string $ratingOpenedYear = null, ?array $ratingNames = null): array
    {
        $ratingNames = $ratingNames ?? array_filter(array_map('trim', DB::table('types')->orderBy('order')->pluck('name', 'order')->all()));
        $ratingTotals = $this->ratingTotals($query, $ratingNames);
        $ratingScope = $ratingOpenedYear ? 'Created in '.$ratingOpenedYear : 'All creation years';
        $date = today('Asia/Riyadh')->format('d M Y');
        $ratingChart = $this->chart('findings-overview-rating-totals', 'Finding totals by rating', array_keys($ratingTotals),
            $this->series($ratingTotals, ['Total', 'Open', 'Closed']), 'As of '.$date.' · '.$ratingScope, 'horizontalBar');
        $ratingFilters = [];
        foreach (['High', 'Moderate', 'Low'] as $rating) {
            $matches = array_keys(array_filter($ratingNames, static fn ($name) => strcasecmp($name, $rating) === 0));
            if (count($matches) === 1) {
                $ratingFilters[$rating] = $matches[0];
            }
        }

        return compact('ratingTotals', 'ratingScope', 'ratingOpenedYear', 'ratingChart', 'ratingFilters');
    }

    private function ratingTotals($query, array $ratingNames): array
    {
        $totals = array_fill_keys(['Total', 'High', 'Moderate', 'Low', 'Other ratings'], ['Total' => 0, 'Open' => 0, 'Closed' => 0]);
        $rows = (clone $query)->select('type', 'status')->selectRaw('COUNT(*) as total')->groupBy('type', 'status')->get();
        foreach ($rows as $row) {
            $rating = ucfirst(strtolower($ratingNames[$row->type] ?? ''));
            $group = in_array($rating, ['High', 'Moderate', 'Low'], true) ? $rating : 'Other ratings';
            foreach (['Total', $group] as $label) {
                $totals[$label]['Total'] += (int) $row->total;
                if ($row->status === 'open') $totals[$label]['Open'] += (int) $row->total;
                if (in_array($row->status, ['closed', 'closed after due'], true)) $totals[$label]['Closed'] += (int) $row->total;
            }
        }
        if (!$totals['Other ratings']['Total']) unset($totals['Other ratings']);

        return $totals;
    }

    private function overviewCharts(Carbon $today, array $opened, array $closed, array $workflow, array $aging,
        array $openDepartments, array $overdueDepartments, array $ratedOpen, array $ratedOverdue, int $eligible, int $onTime, array $periods): array
    {
        $monthly = $yearly = [];
        $cursor = $today->copy()->startOfYear();
        for (; $cursor->lte($today); $cursor->addMonth()) {
            $index = $cursor->month - 1;
            $monthly[$cursor->format('M Y')] = ['Opened' => $opened[$cursor->year][$index] ?? 0, 'Closed' => $closed[$cursor->year][$index] ?? 0];
        }
        for ($year = $today->year - 4; $year <= $today->year; $year++) {
            $label = $year === $today->year && $today->format('m-d') !== '12-31' ? $year.' YTD' : (string) $year;
            $yearly[$label] = ['Opened' => array_sum($opened[$year] ?? []), 'Closed' => array_sum($closed[$year] ?? [])];
        }
        $overdueAging = array_intersect_key($aging, array_flip(['1–30 days overdue', '31–60 days overdue', '61–90 days overdue', 'Over 90 days overdue']));
        arsort($openDepartments);
        $topOpenDepartments = array_slice($openDepartments, 0, 5, true);
        $charts = [
            $this->chart('findings-overview-top-departments', 'Open findings by department', array_keys($topOpenDepartments), [
                ['label' => 'Open findings', 'data' => array_values($topOpenDepartments)],
            ], 'Top five departments by open finding count.', 'horizontalBar'),
            $this->chart('findings-overview-monthly', 'Opened vs. closed · Monthly', array_keys($monthly), $this->series($monthly, ['Opened', 'Closed']), $periods['monthly'], 'line'),
            $this->chart('findings-overview-yearly', 'Opened vs. closed · Yearly', array_keys($yearly), $this->series($yearly, ['Opened', 'Closed']), $periods['yearly']),
            $this->chart('findings-overview-closure', 'On-time closure', $eligible ? ['On time', 'After target'] : [], [['label' => 'Closures', 'data' => $eligible ? [$onTime, $eligible - $onTime] : []]], $periods['activity'].'. Includes closures with valid target dates.', 'doughnut'),
            $this->chart('findings-overview-workflow', 'Work by stage', array_keys($workflow), [['label' => 'Open findings', 'data' => array_values($workflow)]], '', 'doughnut'),
            $this->chart('findings-overview-aging', 'Overdue aging', array_keys($overdueAging), [['label' => 'Overdue findings', 'data' => array_values($overdueAging)]], $periods['backlog']),
        ];
        $charts[] = $this->chart('findings-overview-rating', 'Open findings by rating', array_keys($ratedOpen), [
            ['label' => 'Open', 'data' => array_values($ratedOpen)],
            ['label' => 'Overdue', 'data' => array_values($ratedOverdue)],
        ], 'Overdue findings are included in the open counts.', 'horizontalBar');
        foreach (['overdue' => $overdueDepartments, 'open' => $openDepartments] as $mode => $counts) {
            arsort($counts);
            $total = array_sum($counts);
            $preview = array_slice($counts, 0, 9, true);
            $remaining = array_slice($counts, 9, null, true);
            if ($remaining) {
                $preview['Others ('.count($remaining).')'] = array_sum($remaining);
            }
            $running = 0;
            $share = [];
            foreach ($preview as $count) {
                $running += $count;
                $share[] = round(100 * $running / $total, 1);
            }
            $label = ucfirst($mode).' findings';
            $note = 'Cumulative share is calculated from all matching '.$mode.' findings.';
            if ($remaining) {
                $note = 'Top nine departments plus Others. '.$note;
            }
            $charts[] = $this->chart('findings-overview-department-'.$mode, $label.' by department', array_keys($preview), [
                ['label' => $label, 'data' => array_values($preview)],
            ], $note) + ['pareto' => $share];
        }
        return $charts;
    }

}
