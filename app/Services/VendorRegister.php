<?php

namespace App\Services;

use App\Vendor;
use Illuminate\Database\Eloquent\Builder;

class VendorRegister
{
    public function evaluationFilters(bool $pending = false): array
    {
        $statuses = $pending
            ? ['Vendor under review', 'Awaiting vendor approval', 'Vendor changes requested', 'Vendor approval unknown']
            : ['Approved', 'Awaiting evaluations', 'Evaluation awaiting approval', 'Evaluation changes requested',
                'Scheduled', 'Not scheduled', 'Overdue', 'Due today', 'Due soon', 'Date needs review'];

        return ['status' => array_combine($statuses, $statuses)] + ($pending ? [] : [
            'evaluation_type' => ['Initial evaluation' => 'Initial evaluation', 'Re-evaluation' => 'Re-evaluation', 'none' => 'No evaluation request'],
            'request_progress' => ['none' => 'No request', 'not_started' => 'No roles submitted', 'partial' => 'Some roles submitted', 'complete' => 'All roles submitted'],
            'result' => ['poor' => 'Poor', 'below_average' => 'Below Average', 'fair' => 'Fair', 'good' => 'Good', 'excellent' => 'Excellent', 'none' => 'No result'],
        ]);
    }

    private function applyEvaluationFilters(Builder $query, array $filters): void
    {
        $filters = array_filter(array_intersect_key($filters, array_flip(['status', 'evaluation_type', 'request_progress', 'result'])));
        if (!$filters) return;

        $matchingIds = [];
        (clone $query)->chunkById(250, function ($vendors) use ($filters, &$matchingIds) {
            $states = $this->progress($vendors);
            $results = isset($filters['result']) ? app(VendorEvaluationSummary::class)->forVendors($vendors->modelKeys()) : [];
            foreach ($vendors as $vendor) {
                $state = $states[$vendor->id];
                $request = $state['request'];
                $progress = !$request ? 'none' : ($request['submitted'] >= $request['required'] ? 'complete'
                    : ($request['submitted'] > 0 ? 'partial' : 'not_started'));
                $values = [
                    'status' => $state['status'],
                    'evaluation_type' => $state['evaluation_type'] ?? 'none',
                    'request_progress' => $progress,
                    'result' => strtolower(trim((string) ($results[$vendor->id]->status ?? ''))) ?: 'none',
                ];
                if (array_intersect_assoc($values, $filters) === array_intersect_key($values, $filters)) {
                    $matchingIds[] = $vendor->id;
                }
            }
        });

        $query->whereIntegerInRaw('id', $matchingIds);
    }

    public function dueDates(array $filters): array
    {
        $dates = [];
        $values = $this->query(array_diff_key($filters, array_flip(['due_date', 'due_period', 'due_by'])))
            ->whereNotNull('due_date')->distinct()->orderByDesc('due_date')->pluck('due_date');
        foreach ($values as $value) {
            $date = substr((string) $value, 0, 10);
            if (!preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
                || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) continue;
            $dates[$parts[1]][substr($date, 0, 7)][] = $date;
        }

        return $dates;
    }

    public function progress(\Illuminate\Database\Eloquent\Collection $vendors): array
    {
        $ids = $vendors->modelKeys();
        $workflow = app(VendorWorkflow::class);
        $requests = app(VendorEvaluationCycles::class)->activeSummaries($ids);
        $firstApprovals = app(VendorEvaluationSummary::class)->firstApprovalDates($ids);
        $progress = [];

        foreach ($vendors as $vendor) {
            $request = $requests[$vendor->id] ?? null;
            $firstApproval = $firstApprovals[$vendor->id] ?? null;
            $hasPriorApproval = $firstApproval && $request && $firstApproval < $request['requested_at'];
            $vendorApproval = $workflow->approvalStatus($vendor);
            $nextDue = $vendorApproval === 'approved' ? $vendor->due_date : null;
            $activeRequest = $request && $request['label'] !== 'Approved';
            if ($vendorApproval !== 'approved') {
                $status = [
                    'under_review' => 'Vendor under review',
                    'awaiting_approval' => 'Awaiting vendor approval',
                    'changes_requested' => 'Vendor changes requested',
                ][$vendorApproval] ?? 'Vendor approval unknown';
            } elseif ($activeRequest) {
                $status = [
                    'Awaiting approval' => 'Evaluation awaiting approval',
                    'Changes requested' => 'Evaluation changes requested',
                ][$request['label']] ?? $request['label'];
            } elseif ($nextDue) {
                $schedule = $workflow->evaluationStatus($vendor);
                $status = $schedule === 'Evaluated' ? 'Scheduled' : $schedule;
            } else {
                $status = $firstApproval ? 'Not scheduled' : 'Approved';
            }

            $progress[$vendor->id] = [
                'status' => $status,
                'tone' => [
                    'Vendor under review' => 'warning', 'Awaiting vendor approval' => 'neutral',
                    'Awaiting evaluations' => 'neutral', 'Approved' => 'success',
                    'Evaluation awaiting approval' => 'warning', 'Evaluation changes requested' => 'warning',
                    'Vendor changes requested' => 'danger',
                    'Overdue' => 'danger', 'Due today' => 'warning', 'Due soon' => 'warning',
                ][$status] ?? null,
                'request' => $request,
                'evaluation_type' => $request ? ($hasPriorApproval ? 'Re-evaluation' : 'Initial evaluation') : null,
                'next_due' => $nextDue,
                'has_approved_evaluation' => (bool) $firstApproval,
            ];
        }

        return $progress;
    }

    public function approvalsQuery(array $filters, bool $canReview, bool $canApprove, string $actor): Builder
    {
        $actor = strtolower($actor);
        return $this->query($filters)
            ->whereRaw("LOWER(COALESCE(added_by, '')) <> ?", [$actor])
            ->where(function ($pending) use ($canReview, $canApprove, $actor) {
                if ($canReview) {
                    $pending->whereIn('id', $this->query(['approval' => 'under_review'])
                        ->whereNull('reviewed_at')->select('id'));
                }
                if ($canApprove) {
                    $pending->orWhereIn('id', $this->query(['approval' => 'awaiting_approval'])
                        ->whereNull('approved_at')
                        ->whereRaw("LOWER(COALESCE(reviewed_by, '')) <> ?", [$actor])
                        ->select('id'));
                }
            })
            ->orderBy('id');
    }

    public function query(array $filters): Builder
    {
        $query = Vendor::query()->where('is_deleted', false);
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $match) use ($search) {
                $match->where('vendor_name', 'like', '%'.$search.'%')
                    ->orWhere('scope', 'like', '%'.$search.'%');
                if (preg_match('/^(?:VEN-?)?(\d+)$/i', $search, $parts)) {
                    $match->orWhere('id', (int) $parts[1]);
                }
            });
        }
        if (!empty($filters['type'])) {
            $query->where('vendor_type', $filters['type']);
        }
        if (!empty($filters['group'])) {
            $query->where('vendor_group', $filters['group']);
        }
        if (!empty($filters['frequency'])) {
            $query->where('eval', $filters['frequency']);
        }
        if (!empty($filters['due_date'])) {
            $query->whereDate('due_date', $filters['due_date']);
        } elseif (!empty($filters['due_period'])) {
            $period = $filters['due_period'];
            $yearOnly = strlen($period) === 4;
            $start = \Carbon\Carbon::parse($period.($yearOnly ? '-01-01' : '-01'));
            $end = $yearOnly ? $start->copy()->addYear() : $start->copy()->addMonth();
            $query->where('due_date', '>=', $start->toDateString())->where('due_date', '<', $end->toDateString());
        } elseif (!empty($filters['due_by'])) {
            $query->whereNotNull('due_date')->where('due_date', '<=', $filters['due_by']);
        }
        $approval = "CASE
            WHEN vendor_group = 'Existing' THEN 'approved'
            WHEN LOWER(TRIM(status)) IN ('under_review', 'awaiting_approval', 'changes_requested') THEN LOWER(TRIM(status))
            WHEN approved_at IS NOT NULL OR LOWER(TRIM(status)) = 'approved' THEN 'approved'
            WHEN reviewed_at IS NOT NULL THEN 'awaiting_approval'
            WHEN vendor_group = 'New' THEN 'under_review'
            ELSE 'unknown' END";
        if (!empty($filters['approval'])) {
            if ($filters['approval'] === 'pending') {
                $query->whereRaw("($approval) <> ?", ['approved']);
            } else {
                $query->whereRaw("($approval) = ?", [$filters['approval']]);
            }
        }
        if (!empty($filters['evaluation'])) {
            $today = today()->toDateString();
            $soon = today()->addDays(14)->toDateString();
            $scheduled = "($approval) = 'approved' AND due_date IS NOT NULL";
            $hasEvaluation = "(evaluated_at IS NOT NULL OR EXISTS (
                SELECT 1 FROM vendorhistory WHERE vendorhistory.vendor_id = vendor.id
                    AND vendorhistory.is_deleted = 0 AND vendorhistory.evaluation_date IS NOT NULL))";
            $evaluation = "CASE
                WHEN $scheduled AND due_date < ? THEN 'overdue'
                WHEN $scheduled AND due_date = ? THEN 'due_today'
                WHEN $scheduled AND due_date <= ? THEN 'due_soon'
                WHEN $hasEvaluation THEN 'evaluated'
                WHEN $scheduled THEN 'scheduled'
                ELSE 'not_scheduled' END";
            $query->whereRaw("($evaluation) = ?", [$today, $today, $soon, $filters['evaluation']]);
        }

        $this->applyEvaluationFilters($query, $filters);
        return $query;
    }
}
