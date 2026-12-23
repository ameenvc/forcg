<?php

namespace App\Services;

use App\Mitigation;
use App\RiskHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RiskPerformance
{
    public function snapshot(Carbon $today): array
    {
        $startOfYear = $today->copy()->startOfYear();
        $start = $startOfYear->copy()->subYears(4);
        $end = $today->copy()->endOfDay();
        $trends = [
            'monthly' => $this->emptyTrend($startOfYear, $today, 'Y-m', 'M Y'),
            'yearly' => $this->emptyTrend($start, $today, 'Y', 'Y'),
        ];

        $events = RiskHistory::where('action', 'Periodic Review')
            ->whereBetween('created_at', [$start, $end])->select('created_at');
        foreach ($events->cursor() as $review) {
            $this->countReview($trends, $review->created_at, 'reviews');
        }

        $dateRange = [$start->toDateString(), $today->toDateString()];
        $scheduled = null;
        if (Schema::hasColumn('risks', 'next_review_date')) {
            $scheduled = DB::table('risks')
                ->whereNull('deleted_at')
                ->whereIn('action_status', RiskAnalysisService::OPEN_STAGES)
                ->whereBetween('next_review_date', $dateRange)
                ->select('Rid', 'next_review_date as due_date');
        }
        if (Schema::hasColumn('riskhistory', 'review_due_date')) {
            $recorded = DB::table('riskhistory')->where('action', 'Periodic Review')
                ->whereBetween('review_due_date', $dateRange)
                ->where('created_at', '<=', $end)
                ->select('Rid', 'review_due_date as due_date')->distinct();
            $scheduled = $scheduled ? $scheduled->union($recorded) : $recorded;
        }
        if ($scheduled) {
            foreach ($scheduled->cursor() as $review) {
                $this->countReview($trends, Carbon::parse($review->due_date), 'dueReviews');
            }
        }

        $mitigationStatuses = Mitigation::selectRaw('status, COUNT(*) as action_count')
            ->groupBy('status')->pluck('action_count', 'status');
        $mitigationTotal = (int) $mitigationStatuses->sum();
        $completedStatus = config('constants.risk_management.mitigation.statuses_mapping_progresses.completed');
        $closedStatus = config('constants.risk_management.mitigation.closed');
        $mitigationCompleted = (int) $mitigationStatuses->get($completedStatus, 0) + (int) $mitigationStatuses->get($closedStatus, 0);
        $mitigation = [
            'total' => $mitigationTotal,
            'completed' => $mitigationCompleted,
            'remaining' => $mitigationTotal - $mitigationCompleted,
            'rate' => $mitigationTotal ? (int) round(100 * $mitigationCompleted / $mitigationTotal) : null,
        ];
        foreach ($trends as $period => $trend) {
            $trends[$period]['maxReviews'] = max(1, max($trend['reviews']), max($trend['dueReviews']));
        }
        return compact('trends', 'mitigation');
    }

    private function emptyTrend(Carbon $start, Carbon $today, string $keyFormat, string $labelFormat): array
    {
        $labels = [];
        for ($date = $start->copy(); $date->lte($today); $keyFormat === 'Y' ? $date->addYear() : $date->addMonth()) {
            $labels[$date->format($keyFormat)] = $date->format($labelFormat);
        }
        $counts = array_fill_keys(array_keys($labels), 0);
        return [
            'labels' => $labels,
            'reviews' => $counts,
            'dueReviews' => $counts,
            'reviewWindow' => $start->format('d M Y').' – '.$today->format('d M Y'),
        ];
    }

    private function countReview(array &$trends, Carbon $date, string $series): void
    {
        $trends['yearly'][$series][$date->format('Y')]++;
        $month = $date->format('Y-m');
        if (isset($trends['monthly'][$series][$month])) {
            $trends['monthly'][$series][$month]++;
        }
    }
}
