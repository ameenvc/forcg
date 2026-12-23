<?php

namespace App\Services;

use App\Vendor;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class VendorWorkflow
{
    public function approvalStatus(Vendor $vendor): string
    {
        if ($vendor->vendor_group === 'Existing') {
            return 'approved';
        }

        $status = strtolower(trim((string) $vendor->status));
        if (in_array($status, ['under_review', 'awaiting_approval', 'changes_requested'], true)) {
            return $status;
        }

        if ($vendor->approved_at || $status === 'approved') {
            return 'approved';
        }

        if ($vendor->reviewed_at) {
            return 'awaiting_approval';
        }

        return $vendor->vendor_group === 'New' ? 'under_review' : 'unknown';
    }

    public function evaluationStatus(Vendor $vendor): string
    {
        $approved = $this->approvalStatus($vendor) === 'approved';
        $latest = $vendor->latest_evaluation_date ?: $vendor->evaluated_at;

        if (!$approved || !$vendor->due_date) {
            return $latest ? 'Evaluated' : 'Not scheduled';
        }

        try {
            $due = Carbon::parse($vendor->due_date)->startOfDay();
        } catch (\Exception $exception) {
            return 'Date needs review';
        }

        $today = Carbon::today();
        if ($due->lt($today)) {
            return 'Overdue';
        }
        if ($due->eq($today)) {
            return 'Due today';
        }
        if ($due->lte($today->copy()->addDays(14))) {
            return 'Due soon';
        }

        return $latest ? 'Evaluated' : 'Scheduled';
    }

    public const EVALUATION_MONTHS = [
        'quarterly' => 3, 'half_year' => 6, 'one_year' => 12, 'one_half_year' => 18,
        'two_year' => 24, 'three_year' => 36, 'four_year' => 48, 'five_year' => 60,
    ];

    public static function evaluationFrequencies(): array
    {
        return array_map(function (int $months): string {
            if ($months === 12) {
                return 'Every year';
            }
            if ($months < 24) {
                return 'Every '.$months.' months';
            }

            return 'Every '.intdiv($months, 12).' years';
        }, self::EVALUATION_MONTHS);
    }

    public static function evaluationFrequencyLabel(?string $frequency): string
    {
        return self::evaluationFrequencies()[$frequency] ?? ($frequency ?: '—');
    }

    public function nextEvaluationDate(?string $frequency): ?string
    {
        $months = self::EVALUATION_MONTHS[$frequency] ?? null;
        return $months ? today()->addMonthsNoOverflow($months)->toDateString() : null;
    }

    public function canArchive(): bool
    {
        return Auth::guard('admin')->check() || Gate::allows('delete-vendor');
    }

    public function actorReference(): string
    {
        $user = Auth::user();
        return (string) (($user->employeeid ?? null) ?: $user->email);
    }

    public function canRequestEvaluation(): bool
    {
        return Auth::guard('admin')->check() || Gate::any(['edit-vendor', 'edit-all', 'review-vendor']);
    }

    public function allows(Vendor $vendor, string $action): bool
    {
        if ($vendor->is_deleted) {
            return false;
        }

        $status = $this->approvalStatus($vendor);
        $isAdmin = Auth::guard('admin')->check();
        $actor = $this->actorReference();
        $independentOfCreator = strcasecmp($actor, (string) $vendor->added_by) !== 0;
        if ($action === 'review') {
            return $status === 'under_review' && !$vendor->reviewed_at && $independentOfCreator && ($isAdmin || Gate::allows('review-vendor'));
        }
        if ($action === 'approve') {
            return $status === 'awaiting_approval' && !$vendor->approved_at && $independentOfCreator
                && strcasecmp($actor, (string) $vendor->reviewed_by) !== 0 && ($isAdmin || Gate::allows('approve-vendor'));
        }
        if ($action === 'edit') {
            return $isAdmin || Gate::any(['edit-vendor', 'edit-all'])
                || (!$independentOfCreator && in_array($status, ['under_review', 'changes_requested'], true));
        }
        return false;
    }
}
