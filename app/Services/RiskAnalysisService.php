<?php

namespace App\Services;

use App\Mitigation;
use App\Risk;
use App\User;
use Carbon\Carbon;

class RiskAnalysisService
{
    public const RATINGS = ['High', 'Moderate', 'Low', 'Unassessed'];

    private const PENDING_MITIGATION_STATUSES = ['not_started', 'in_progress'];

    public const OPEN_STAGES = ['Under review', 'Rejected', 'Active Risk', 'Action under review', 'Completed', 'Awaiting Periodic Review'];

    public function pendingMitigationActions(?int $openedYear = null)
    {
        return Mitigation::query()->whereIn('status', self::PENDING_MITIGATION_STATUSES)
            ->whereHas('risk', function ($risks) use ($openedYear) {
                $risks->whereNull('risks.deleted_at')->whereIn('action_status', self::OPEN_STAGES);
                if ($openedYear !== null) {
                    $risks->whereYear('created_at', $openedYear);
                }
            });
    }

    public function withPendingMitigations($query)
    {
        return $query->with(['mitigations' => function ($mitigations) {
            $mitigations->select('id', 'risk_id', 'due_date', 'status')
                ->whereIn('status', self::PENDING_MITIGATION_STATUSES)
                ->whereNotNull('due_date');
        }]);
    }

    private function mitigationDeadline(Mitigation $action): ?string
    {
        return in_array($action->status, self::PENDING_MITIGATION_STATUSES, true)
            ? $this->date($action->due_date)
            : null;
    }

    private function mitigationFlags(Mitigation $action, string $today): array
    {
        $due = $this->mitigationDeadline($action);
        return [
            'overdue' => $due !== null && $due < $today,
            'not_started' => $action->status === 'not_started',
            'closure' => $action->status === 'completed',
        ];
    }

    public function matchesMitigationQueue(Mitigation $action, string $queue, $year, string $today): bool
    {
        $risk = $action->risk;
        return $risk && !$risk->trashed()
            && in_array($risk->action_status, self::OPEN_STAGES, true)
            && $this->matchesCreationYear($risk, $year)
            && $this->mitigationFlags($action, $today)[$queue];
    }

    private function ownerEmails(Risk $risk): array
    {
        return array_filter(array_map('trim', explode(',', (string) $risk->risk_owner)));
    }

    public function assignedTo(Risk $risk, string $email): bool
    {
        return $email !== '' && (
            in_array($email, array_map('strtolower', $this->ownerEmails($risk)), true)
            || $email === strtolower(trim((string) optional($risk->riskreviewer)->email))
        );
    }

    public function matchesCreationYear(Risk $risk, $year): bool
    {
        return $year === null || substr((string) $this->creationDate($risk), 0, 4) === (string) $year;
    }

    public function matchesBacklogView(Risk $risk, string $view, string $today): bool
    {
        return $this->backlogFlags($risk, $today, $view === 'overdue')[$view];
    }

    private function backlogFlags(Risk $risk, string $today, bool $includeDue = true): array
    {
        $stage = $risk->action_status;
        $deadlines = $includeDue ? $risk->mitigations->map(fn ($action) => $this->mitigationDeadline($action))->filter() : collect();
        if ($includeDue && $stage !== 'Completed' && ($target = $this->date($risk->action_target))) {
            $deadlines->push($target);
        }
        $due = $deadlines->min();

        return [
            'open' => true,
            'review' => in_array($stage, ['Under review', 'Action under review', 'Awaiting Periodic Review'], true),
            'closure' => $stage === 'Completed',
            'overdue' => $due !== null && $due < $today,
            'due' => $due,
        ];
    }

    public function backlog($year, string $viewerEmail, Carbon $today): array
    {
        $risks = Risk::with([
            'mitigations:id,risk_id,department_id,owner,action_id,action_name,due_date,status',
            'mitigations.user:id,name',
            'mitigations.department:id,departmentname',
            'riskreviewer',
            'department:id,departmentname',
        ])
            ->whereIn('action_status', self::OPEN_STAGES)
            ->select('Rid', 'grp_id', 'riskname', 'action_status', 'action_target', 'risk_owner', 'riskreviewer_id', 'riskarea', 'rank', 'created_at', 'date')
            ->get();
        $counts = $myWork = array_fill_keys(['open', 'overdue', 'review', 'closure'], 0);
        $overdue = $missingMitigation = [];
        $stages = $departments = $mitigationDepartments = [];
        $aging = array_fill_keys(['1–30 days', '31–60 days', '61–90 days', 'Over 90 days'], 0);
        $mitigationAges = [];
        $mitigationQueues = array_fill_keys(['overdue', 'not_started', 'closure'], 0);
        foreach ($risks as $risk) {
            if (!$this->matchesCreationYear($risk, $year)) {
                continue;
            }
            $flags = $this->backlogFlags($risk, $today->toDateString());
            $mine = $this->assignedTo($risk, $viewerEmail);
            foreach ($counts as $key => $count) {
                $counts[$key] += (int) $flags[$key];
                $myWork[$key] += (int) ($mine && $flags[$key]);
            }
            $rating = $this->rating($risk);
            $stage = $risk->action_status;
            $stages[$stage] = ($stages[$stage] ?? 0) + 1;
            $department = trim((string) optional($risk->department)->departmentname) ?: 'Unassigned';
            $departments[$department]['open'] = ($departments[$department]['open'] ?? 0) + 1;
            $departments[$department]['overdue'] = ($departments[$department]['overdue'] ?? 0) + (int) $flags['overdue'];
            $departments[$department]['high'] = ($departments[$department]['high'] ?? 0) + (int) ($rating === 'High');
            if ($rating === 'High' && $risk->mitigations->isEmpty()) {
                $missingMitigation[$risk->Rid] = $risk;
            }
            foreach ($risk->mitigations as $action) {
                $actionFlags = $this->mitigationFlags($action, $today->toDateString());
                foreach ($actionFlags as $queue => $matches) {
                    $mitigationQueues[$queue] += (int) $matches;
                }
                if (in_array($action->status, self::PENDING_MITIGATION_STATUSES, true)) {
                    $actionDepartment = trim((string) optional($action->department)->departmentname) ?: 'Unassigned';
                    $mitigationDepartments[$actionDepartment]['open'] = ($mitigationDepartments[$actionDepartment]['open'] ?? 0) + 1;
                    $mitigationDepartments[$actionDepartment]['overdue'] = ($mitigationDepartments[$actionDepartment]['overdue'] ?? 0) + (int) $actionFlags['overdue'];
                }
                if (!$actionFlags['overdue']) {
                    continue;
                }
                $due = $this->mitigationDeadline($action);
                $days = (int) abs(Carbon::parse($due, $today->getTimezone())->diffInDays($today));
                $overdue[] = ['risk' => $risk, 'action' => $action, 'due' => $due, 'days' => $days,
                    'responsible' => optional($action->user)->name];
                $mitigationAges[] = $days;
                $bucket = $days <= 30 ? '1–30 days' : ($days <= 60 ? '31–60 days' : ($days <= 90 ? '61–90 days' : 'Over 90 days'));
                $aging[$bucket]++;
            }
        }

        if ($missingMitigation) {
            foreach (Mitigation::whereNotNull('link_other_risk')->select('link_other_risk')->cursor() as $action) {
                $linked = json_decode($action->link_other_risk, true);
                if (is_array($linked)) {
                    $missingMitigation = array_diff_key($missingMitigation, $linked);
                }
                if (!$missingMitigation) {
                    break;
                }
            }
        }
        $missingMitigationCount = count($missingMitigation);
        ksort($missingMitigation);
        usort($overdue, fn ($a, $b) => [$a['due'], $a['action']->id] <=> [$b['due'], $b['action']->id]);
        $missingSlots = min($missingMitigationCount, max(3, 6 - count($overdue)));
        $missingRows = array_slice($missingMitigation, 0, $missingSlots);
        $emails = collect($missingRows)->flatMap(fn ($risk) => $this->ownerEmails($risk))
            ->map(fn ($email) => strtolower($email))->unique();
        $owners = User::withTrashed()->whereIn(\DB::raw('LOWER(email)'), $emails->all())->pluck('name', 'email')
            ->mapWithKeys(fn ($name, $email) => [strtolower($email) => $name]);
        $attention = [];
        foreach ($missingRows as $risk) {
            $attention[] = [
                'risk' => $risk, 'action' => null,
                'responsible' => collect($this->ownerEmails($risk))->map(fn ($email) => $owners->get(strtolower($email), $email))->implode(', '),
            ];
        }
        $attention = array_merge($attention, array_slice($overdue, 0, 6 - count($attention)));

        arsort($stages);
        $medianDays = collect($mitigationAges)->median();
        $overdueMitigations = count($mitigationAges);
        $workload = compact('stages', 'departments', 'mitigationDepartments', 'aging', 'medianDays', 'overdueMitigations', 'mitigationQueues');

        return compact('counts', 'myWork', 'attention', 'missingMitigationCount', 'workload');
    }

    public function ratingTotals($year): array
    {
        $totals = array_fill_keys(array_merge(['All risks'], self::RATINGS), ['total' => 0, 'open' => 0, 'closed' => 0]);
        foreach (Risk::select('Rid', 'rank', 'action_status', 'created_at', 'date')->cursor() as $risk) {
            if (!$this->matchesCreationYear($risk, $year)) {
                continue;
            }
            $rating = $this->rating($risk);
            $open = (int) in_array($risk->action_status, self::OPEN_STAGES, true);
            $closed = (int) ($risk->action_status === 'Closed');
            foreach (['All risks', $rating] as $key) {
                $totals[$key]['total']++;
                $totals[$key]['open'] += $open;
                $totals[$key]['closed'] += $closed;
            }
        }
        return $totals;
    }

    private function rating(Risk $risk): string
    {
        return in_array($risk->rank, ['High', 'Moderate', 'Low'], true) ? $risk->rank : 'Unassessed';
    }

    private function creationDate(Risk $risk)
    {
        return $this->date($risk->getRawOriginal('created_at')) ?: $this->date($risk->getRawOriginal('date'));
    }

    public function applyRegisterFilters($query, array $filters)
    {
        $binary = $query->getConnection()->getDriverName() === 'mysql' ? 'BINARY ' : '';
        $rankColumn = $query->getConnection()->getQueryGrammar()->wrap('rank');
        $groupColumn = $query->getConnection()->getQueryGrammar()->wrap('riskgroup');
        $rank = $filters['rank'] ?? null;
        if ($rank === 'Unassessed') {
            $query->where(function ($q) use ($binary, $rankColumn) { $q->whereNull('rank')->orWhereRaw($binary.$rankColumn.' NOT IN (?, ?, ?)', ['High', 'Moderate', 'Low']); });
        } elseif ($rank) {
            $query->whereRaw($binary.$rankColumn.' = ?', [$rank]);
        }
        $group = $filters['riskgroup'] ?? null;
        if ($group !== null && $group !== '') {
            $query->where(function ($q) use ($binary, $group, $groupColumn) {
                $q->whereRaw($binary."TRIM(COALESCE(".$groupColumn.", '')) = ?", [$group]);
                if ($group === 'Unspecified') $q->orWhereRaw("TRIM(COALESCE(".$groupColumn.", '')) = ''");
            });
        }
        return $query;
    }

    private function date($value)
    {
        if (!$value) return null;
        $value = trim((string) $value);
        foreach (['Y-m-d H:i:s', 'Y-m-d', 'd-m-Y h:i:s A', 'd-m-Y h:i A', 'd-m-Y H:i:s', 'd-m-Y', 'd/m/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value, config('app.timezone'));
                if ($date && $date->format($format) === $value) return $date->format('Y-m-d');
            } catch (\Exception $exception) {
                // Try the next documented legacy format; never guess ambiguous dates.
            }
        }
        return null;
    }

    private function bucket()
    {
        return ['counts' => ['total' => 0, 'High' => 0, 'Moderate' => 0, 'Low' => 0, 'Unassessed' => 0], 'departments' => [], 'dates' => [], 'stages' => [], 'responses' => [], 'quality' => ['unassigned_owner' => 0, 'missing_response' => 0, 'undated' => 0]];
    }

    private function add(array &$bucket, $rating, $department, $date, $stage, $response, $owner)
    {
        $bucket['counts']['total']++;
        $bucket['counts'][$rating]++;
        if (!isset($bucket['departments'][$department])) $bucket['departments'][$department] = $this->bucket()['counts'];
        $bucket['departments'][$department]['total']++;
        $bucket['departments'][$department][$rating]++;
        if ($date) $bucket['dates'][$date] = ($bucket['dates'][$date] ?? 0) + 1;
        else $bucket['quality']['undated']++;
        $bucket['stages'][$stage] = ($bucket['stages'][$stage] ?? 0) + 1;
        $bucket['responses'][$response ?: 'Not recorded'] = ($bucket['responses'][$response ?: 'Not recorded'] ?? 0) + 1;
        if (!$owner) $bucket['quality']['unassigned_owner']++;
        if (!$response) $bucket['quality']['missing_response']++;
    }

    private function periodicReviewQueue(array $stages): array
    {
        $pending = $stages['Awaiting Periodic Review'] ?? 0;
        $total = $pending + ($stages['Active Risk'] ?? 0);
        return [
            'pending' => $pending,
            'total' => $total,
            'rate' => $total ? (int) round(100 * $pending / $total) : null,
        ];
    }

    public function snapshot(array $filters)
    {
        $all = $this->bucket(); $groups = []; $excludedUndated = 0;
        $query = Risk::leftJoin('departments', 'risks.riskarea', '=', 'departments.id')
            ->select('risks.Rid', 'risks.riskgroup', 'risks.rank', 'risks.created_at', 'risks.date', 'risks.action_status', 'risks.risk_owner', 'risks.risk_response', 'departments.code');
        if (($filters['scope'] ?? 'all') === 'closed') $query->where('risks.action_status', 'Closed');
        if (($filters['scope'] ?? 'all') === 'current') $query->whereIn('risks.action_status', self::OPEN_STAGES);
        foreach ($query->cursor() as $risk) {
            $date = $this->creationDate($risk);
            if (!$date && (!empty($filters['from']) || !empty($filters['to']))) { $excludedUndated++; continue; }
            if ($date && ((!empty($filters['from']) && $date < $filters['from']) || (!empty($filters['to']) && $date > $filters['to']))) continue;
            $group = trim((string) $risk->riskgroup) ?: 'Unspecified';
            $department = trim((string) $risk->code) ?: 'Unassigned';
            $rating = $this->rating($risk);
            $stage = trim((string) $risk->action_status) ?: 'Not recorded';
            $response = trim((string) $risk->risk_response);
            $owner = trim((string) $risk->risk_owner);
            if (!isset($groups[$group])) $groups[$group] = $this->bucket();
            $this->add($all, $rating, $department, $date, $stage, $response, $owner);
            $this->add($groups[$group], $rating, $department, $date, $stage, $response, $owner);
        }
        ksort($groups); ksort($all['departments']); ksort($all['dates']);
        foreach ($groups as &$group) {
            ksort($group['dates']);
            ksort($group['departments']);
            $group['reviewQueue'] = $this->periodicReviewQueue($group['stages']);
        }
        unset($group);
        return ['totals' => $all['counts'], 'groups' => $groups, 'departments' => $all['departments'], 'dates' => $all['dates'], 'stages' => $all['stages'], 'reviewQueue' => $this->periodicReviewQueue($all['stages']), 'responses' => $all['responses'], 'quality' => $all['quality'], 'excluded_undated' => $excludedUndated];
    }
}
