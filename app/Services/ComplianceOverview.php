<?php

namespace App\Services;

use App\CompliancePeriodicEvaluationHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ComplianceOverview
{
    public function snapshot($actor, ?int $year): array
    {
        $records = $actor ? app(ComplianceWorkspace::class)->legalRecords($actor) : collect();
        $today = Carbon::today('Asia/Riyadh');
        $years = $records->map(fn ($record) => substr((string) $record->getRawOriginal('created_at'), 0, 4))
            ->unique()->all();
        if ($year) {
            $records = $records->filter(fn ($record) => (int) substr((string) $record->getRawOriginal('created_at'), 0, 4) === $year);
        }
        $groups = array_fill_keys(['Not complied', 'Partially complied', 'Evaluation or review pending', 'Periodic evaluation due', 'No responsible person recorded'], []);
        $outcomes = ['Complied', 'Not Complied', 'Partially Complied'];
        $evaluated = $agreed = 0;
        $statuses = $departmentCounts = $departmentOutcomes = $owners = [];
        foreach ($records as $record) {
            $status = trim((string) $record->comp_status) ?: 'Not recorded';
            $statuses[$status] = ($statuses[$status] ?? 0) + 1;
            $hasOutcome = in_array($status, $outcomes, true);
            $evaluated += (int) $hasOutcome;
            $agreed += (int) ($record->pro_status === 'Agreed by HOD');
            $department = optional($record->dep)->departmentname ?: 'Unassigned or other';
            if ($status !== 'Under Review') $departmentCounts[$department] = ($departmentCounts[$department] ?? 0) + 1;
            if ($hasOutcome) {
                $departmentOutcomes[$department] ??= array_fill_keys($outcomes, 0);
                $departmentOutcomes[$department][$status]++;
            }
            $owner = trim((string) $record->responsibility);
            $flags = [
                'Not complied' => $status === 'Not Complied',
                'Partially complied' => $status === 'Partially Complied',
                'Evaluation or review pending' => in_array($status, ['Under Review', 'Awaiting Compliance Evaluation', 'Awaiting Periodic Evaluation'], true),
                'Periodic evaluation due' => $status === 'Periodic Evaluation On Due',
                'No responsible person recorded' => in_array(strtolower($owner), ['', 'null', '-'], true),
            ];
            if (!$flags['No responsible person recorded']) {
                $owners[$owner] ??= ['name' => optional($record->responsible)->name ?: $owner, 'count' => 0];
                $owners[$owner]['count']++;
            }
            foreach (array_keys(array_filter($flags)) as $group) {
                $groups[$group][] = [
                    'reference' => ComplianceWorkspace::legalReference($record),
                    'title' => Str::limit(trim(strip_tags((string) $record->requirement)), 120),
                    'url' => route('user.compliance.detail', $record->Cid),
                ];
            }
        }
        arsort($departmentCounts);
        ksort($departmentOutcomes, SORT_NATURAL | SORT_FLAG_CASE);
        $workload = compact('statuses', 'departmentCounts', 'departmentOutcomes', 'owners', 'agreed');
        $trend = $this->evaluationTrend($records->pluck('Cid')->all(), $today);
        return ['groups' => $groups, 'years' => $years, 'year' => $year, 'asOf' => $today->format('d M Y'),
            'total' => $records->count(), 'evaluated' => $evaluated, 'workload' => $workload,
            'trend' => $trend['monthly'] ?? null, 'yearlyTrend' => $trend['yearly'] ?? null, 'trendPeriods' => $trend['periods'] ?? null];
    }

    private function evaluationTrend(array $ids, Carbon $today): ?array
    {
        $history = new CompliancePeriodicEvaluationHistory;
        if (!Schema::hasTable($history->getTable())) return null;

        $start = $today->copy()->startOfYear();
        $yearStart = $start->copy()->subYears(4);
        $years = array_fill_keys(range($yearStart->year, $today->year), 0);
        $months = [];
        for ($month = $start->copy(); $month->lte($today); $month->addMonth()) {
            $months[$month->format('Y-m')] = 0;
        }
        foreach (array_chunk($ids, 1000) as $chunk) {
            $events = $history->newQuery()
                ->whereIntegerInRaw('compliance_id', $chunk)
                ->where('periodic_evaluation_at', '>=', $yearStart->toDateString())
                ->where('periodic_evaluation_at', '<', $today->copy()->addDay()->toDateString())
                ->whereIn('new_status', ['Complied', 'Not Complied', 'Partially Complied'])
                ->select('compliance_id', 'periodic_evaluation_at', 'new_status')->distinct()->cursor();

            foreach ($events as $event) {
                $date = SafetyOverview::date($event->periodic_evaluation_at);
                if (!$date || $date > $today->toDateString()) continue;
                $month = substr($date, 0, 7);
                $year = (int) substr($date, 0, 4);
                if (isset($months[$month])) $months[$month]++;
                if (isset($years[$year])) $years[$year]++;
            }
        }
        $periods = OverviewPeriods::labels($start, $today, $today);
        return ['monthly' => $months, 'yearly' => $years, 'periods' => $periods];
    }
}
