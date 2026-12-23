<?php

namespace App\Services;

use App\EmployeeDetails;
use App\Risk;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class OverviewExceptions
{
    public function riskReviews(RiskAnalysisService $analysis, $year, Carbon $today): array
    {
        $schedule = app(RiskReviewStatus::class);
        $groups = array_fill_keys(['Overdue', 'Due in the next 30 days', 'Missing a schedule'], []);
        if (!Schema::hasColumn('risks', 'next_review_date')) {
            return ['available' => false, 'groups' => $groups];
        }

        $through = $today->copy()->addDays(30)->toDateString();
        $risks = Risk::whereIn('action_status', ['Active Risk', 'Awaiting Periodic Review'])
            ->select('Rid', 'grp_id', 'riskname', 'rank', 'next_review_date', 'created_at', 'date')
            ->orderBy('next_review_date')->orderBy('Rid')->cursor();

        foreach ($risks as $risk) {
            if (!$analysis->matchesCreationYear($risk, $year)) continue;
            $due = optional($schedule->date($risk->next_review_date))->toDateString();
            if ($due && $due > $through) continue;
            $group = !$due ? 'Missing a schedule' : ($due < $today->toDateString() ? 'Overdue' : 'Due in the next 30 days');
            $groups[$group][] = [
                'reference' => $risk->grp_id, 'title' => $risk->riskname, 'high' => $risk->rank === 'High',
                'due' => $due, 'url' => route('risk.detail', $risk->Rid),
            ];
        }

        return ['available' => true, 'groups' => $groups];
    }

    public function auditRepeats($query, $departmentNames): array
    {
        if (!Schema::hasColumn('issues', 'auditid')) return [];

        $matches = [];
        $findings = (clone $query)->select('issues.id', 'issues.auditid', 'issues.department', 'issues.title', 'issues.category')
            ->whereExists(function ($audit) {
                $audit->selectRaw('1')->from('audit')->whereColumn('audit.id', 'issues.auditid');
            })->orderBy('issues.id')->cursor();

        foreach ($findings as $finding) {
            $title = trim(preg_replace('/\s+/u', ' ', (string) $finding->title) ?? '');
            if ($title === '' || !$departmentNames->has($finding->department)) continue;
            $matches[$finding->department][mb_strtolower($title)][] = $finding;
        }

        $departments = [];
        foreach ($matches as $department => $titles) {
            foreach ($titles as $findings) {
                $audits = array_unique(array_column($findings, 'auditid'));
                if (count($audits) < 2) continue;
                $departments[$departmentNames[$department]][] = [
                    'title' => $findings[0]->title, 'audits' => count($audits), 'findings' => $findings,
                ];
            }
        }
        uasort($departments, fn ($a, $b) => count($b) <=> count($a));
        return $departments;
    }

    public function corrective($query, int $year): array
    {
        $groups = array_fill_keys(['Repeat NCRs', 'Reopened NCRs', 'Awaiting effectiveness verification', 'Failed effectiveness verification'], []);
        $query = clone $query;
        foreach (['is_previously_occurred', 'previous_ncr_reference', 'is_reopened'] as $column) {
            if (Schema::hasColumn('corrective', $column)) $query->addSelect($column);
        }
        $query->whereIn('status', ['open', 'closed', 'closed after due']);
        if ($year) $query->whereYear('created_at', $year);

        foreach ($query->reorder('id', 'desc')->cursor() as $record) {
            $evidence = json_decode((string) $record->closure_evidence, true);
            $outcome = $evidence['effectiveness'] ?? null;
            $open = $record->status === 'open';
            $flags = [
                'Repeat NCRs' => $record->is_previously_occurred === 'yes' || (int) $record->previous_ncr_reference > 0,
                'Reopened NCRs' => (bool) $record->is_reopened,
                'Awaiting effectiveness verification' => $open && $record->processstage === 'Actions Completed',
                'Failed effectiveness verification' => $outcome === 'ineffective',
            ];
            foreach (array_keys(array_filter($flags)) as $group) {
                $groups[$group][] = ['reference' => $record->issueid, 'title' => $record->title,
                    'url' => route('corrective.detail', $record->id)];
            }
        }
        return $groups;
    }

    public function hazards($query, $ratings, int $year, string $today, string $from, string $to): array
    {
        $query = (clone $query)->addSelect('area_id', 'area')
            ->with(['subdiv' => fn ($area) => $area->withTrashed()->select('id', 'name')]);
        $hotspots = [];
        $trend = [];
        $totals = ['open' => 0, 'overdue' => 0, 'unassigned' => 0];
        $safety = new SafetyOverview('hseobservation');

        $query->chunkById(500, function ($records) use ($ratings, $year, $today, $from, $to, $safety, &$hotspots, &$trend, &$totals) {
            foreach ($records as $record) {
                if (strtolower(trim((string) ($ratings[$record->type] ?? ''))) !== 'high') continue;
                $created = SafetyOverview::date(substr((string) $record->getRawOriginal('created_at'), 0, 10));
                $reported = SafetyOverview::date($record->postdate) ?? $created;
                $area = trim((string) optional($record->subdiv)->name);
                $legacyArea = trim((string) $record->area);
                $area = $area ?: ($legacyArea !== '' && !is_numeric($legacyArea) ? $legacyArea : 'Area not recorded');
                $category = $safety->categoryLabel($record);
                $key = json_encode([$area, $category]);
                if ($reported && $reported >= $from && $reported <= $to) {
                    $month = substr($reported, 0, 7);
                    $trend[$key]['area'] = $area;
                    $trend[$key]['category'] = $category;
                    $trend[$key]['counts'][$month] = ($trend[$key]['counts'][$month] ?? 0) + 1;
                }
                if ($record->status !== 'open' || ($year && (int) substr((string) $created, 0, 4) !== $year)) continue;
                $deadline = SafetyOverview::date($record->duedate);
                $flags = ['open' => true, 'overdue' => $deadline && $deadline < $today,
                    'unassigned' => !array_filter(array_map('trim', explode(',', (string) $record->responsibility)))];
                $hotspots[$key] ??= ['area' => $area, 'category' => $category, 'open' => 0, 'overdue' => 0, 'unassigned' => 0];
                foreach ($flags as $metric => $matches) {
                    $hotspots[$key][$metric] += (int) $matches;
                    $totals[$metric] += (int) $matches;
                }
            }
        });
        foreach ($trend as &$row) {
            ksort($row['counts']);
        }
        unset($row);
        uasort($hotspots, fn ($a, $b) => ($b['open'] <=> $a['open'])
            ?: ($b['overdue'] <=> $a['overdue'])
            ?: ([$a['area'], $a['category']] <=> [$b['area'], $b['category']]));
        uasort($trend, fn ($a, $b) => array_sum($b['counts']) <=> array_sum($a['counts']));
        return compact('hotspots', 'trend', 'totals');
    }

    public function nearMiss($query, int $year, string $today, string $from, string $to, string $reporterPeriod): array
    {
        $query = clone $query;
        $columns = Schema::getColumnListing('nearmiss');
        foreach (['reporter_type', 'employeeid', 'reporter_name', 'reportedId', 'reportedName', 'email', 'initial_reviewed_at'] as $column) {
            if (in_array($column, $columns, true)) $query->addSelect($column);
        }
        $todayDate = Carbon::parse($today);
        $reporterStart = null;
        if ($reporterPeriod === 'year') {
            $reporterStart = $todayDate->copy()->startOfYear()->toDateString();
        } elseif (in_array($reporterPeriod, ['30', '90'], true)) {
            $reporterStart = $todayDate->copy()->subDays((int) $reporterPeriod - 1)->toDateString();
        }
        $groups = array_fill_keys(['Employee', 'Guest', 'Not recorded'], ['pending' => 0, 'durations' => []]);
        $pending = $reporters = [];
        foreach ($query->orderBy('id')->cursor() as $record) {
            $created = SafetyOverview::date(substr((string) $record->getRawOriginal('created_at'), 0, 10));
            $type = ucfirst(strtolower(trim((string) $record->reporter_type)));
            $employee = trim((string) ($record->employeeid ?: $record->reportedId));
            if (!in_array($type, ['Employee', 'Guest'], true)) {
                $type = $employee || $record->postedby ? 'Employee' : 'Not recorded';
            }
            if ($record->status === 'open' && in_array($record->processstage, ['Guest Submitted', 'Initial Review', 'Entry Under Review'], true)
                && (!$year || (int) substr((string) $created, 0, 4) === $year)) {
                $groups[$type]['pending']++;
                $pending[] = ['reference' => $record->getRegisterReferenceAttribute(), 'title' => $record->title,
                    'url' => route('nearmiss.detail', $record->id), 'type' => $type,
                    'age' => $created && $created <= $today ? (int) abs(Carbon::parse($created)->diffInDays($todayDate)) : null];
            }
            $submittedAt = (string) $record->getRawOriginal('created_at');
            $reviewedAt = (string) $record->initial_reviewed_at;
            $reviewed = SafetyOverview::date($reviewedAt);
            if ($created && SafetyOverview::date($submittedAt) && $reviewed && $reviewed >= $created && $reviewed >= $from && $reviewed <= $to) {
                $seconds = (int) Carbon::parse($submittedAt)->diffInSeconds(Carbon::parse($reviewedAt), false);
                if ($seconds >= 0) $groups[$type]['durations'][] = $seconds / 86400;
            }
            if (!$created || $created > $today || ($reporterStart && $created < $reporterStart)) continue;
            $name = trim((string) ($record->reporter_name ?: $record->reportedName));
            $employeeId = $type === 'Employee' ? ($employee ?: trim((string) $record->postedby)) : '';
            $guestEmail = $type === 'Guest' ? strtolower(trim((string) $record->email)) : '';
            if ($employeeId === '' && ($guestEmail === '' || $name === '')) continue;
            $key = $employeeId !== '' ? 'employee:'.$employeeId : 'guest:'.$guestEmail;
            $reporters[$key] ??= ['name' => $name, 'employee' => $employeeId, 'type' => $type, 'count' => 0];
            if ($reporters[$key]['name'] === '' && $name !== '') $reporters[$key]['name'] = $name;
            $reporters[$key]['count']++;
        }
        usort($pending, fn ($a, $b) => ($b['age'] ?? -1) <=> ($a['age'] ?? -1));
        $durations = array_merge(...array_column($groups, 'durations'));
        foreach ($groups as &$group) {
            $group['sample'] = count($group['durations']);
            $group['median'] = collect($group['durations'])->median();
            unset($group['durations']);
        }
        unset($group);

        $employees = array_values(array_filter(array_unique(array_column($reporters, 'employee'))));
        $reporterNames = [];
        foreach (array_chunk($employees, 500) as $ids) {
            if (Schema::hasTable((new EmployeeDetails)->getTable())) {
                $reporterNames += EmployeeDetails::whereIn('emp_number', $ids)->whereNotNull('emp_name')->pluck('emp_name', 'emp_number')->all();
            }
            if (Schema::hasColumn('users', 'employeeid')) {
                $reporterNames += User::withTrashed()->whereIn('employeeid', $ids)->whereNotNull('name')->pluck('name', 'employeeid')->all();
            }
        }
        $named = [];
        foreach ($reporters as $reporter) {
            $name = $reporter['name'] ?: ($reporterNames[$reporter['employee']] ?? '');
            if (trim($name) !== '') $named[] = ['name' => $name, 'type' => $reporter['type'], 'count' => $reporter['count']];
        }
        usort($named, fn ($a, $b) => ($b['count'] <=> $a['count']) ?: strcasecmp($a['name'], $b['name']));
        return ['groups' => $groups, 'pending' => $pending, 'median' => collect($durations)->median(),
            'sample' => count($durations), 'reporters' => array_slice($named, 0, 10)];
    }
}
