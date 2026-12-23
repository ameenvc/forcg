<?php

namespace App\Services;

use App\Ohs;
use Illuminate\Support\Facades\DB;

class OhsRiskSignals
{
    public function comparisons(int $department, string $hazard, int $severity, int $likelihood): array
    {
        $tokens = preg_split('/[^\pL\pN]+/u', mb_strtolower($hazard), -1, PREG_SPLIT_NO_EMPTY);
        $tokens = array_slice(array_values(array_unique(array_filter($tokens, function ($word) {
            return mb_strlen($word) >= 4 && !in_array($word, ['with', 'from', 'during', 'risk', 'hazard', 'work'], true);
        }))), 0, 4);
        $energyWarning = $severity * $likelihood < 4 && preg_match(
            '/\b(high voltage|stored energy|energized|pressurized|confined space|rotating machinery)\b/i', $hazard
        ) ? 'Review this low score against the credible harm and verify any isolation or engineering controls.' : null;
        if (!$tokens) {
            return ['sample' => 0, 'warning' => $energyWarning];
        }

        $query = Ohs::query()->join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->where('ohs.department', $department)->where('ohs.risk_status', 'Reviewed')
            ->whereBetween('ohsrisk.OrS', [1, 4])->whereBetween('ohsrisk.OrL', [1, 4]);

        foreach ($tokens as $token) {
            $query->whereRaw('LOWER(ohsrisk.hazards) LIKE ?', ['%'.$token.'%']);
        }

        $rows = $query->orderByDesc('ohsrisk.id')->limit(50)->get(['ohsrisk.OrS', 'ohsrisk.OrL']);
        if ($rows->count() < 3) {
            return ['sample' => $rows->count(), 'warning' => $energyWarning];
        }

        $pastSeverity = $rows->median('OrS');
        $pastLikelihood = $rows->median('OrL');
        $warnings = $energyWarning ? [$energyWarning] : [];
        if ($pastSeverity - $severity >= 1) {
            $warnings[] = 'Severity is below the median for similar reviewed hazards.';
        }
        if ($pastLikelihood - $likelihood >= 1) {
            $warnings[] = 'Likelihood is below the median for similar reviewed hazards.';
        }
        return ['sample' => $rows->count(), 'severity' => $pastSeverity, 'likelihood' => $pastLikelihood,
            'warning' => implode(' ', $warnings) ?: null];
    }

    public function taskExamples(int $department, string $task): array
    {
        $words = preg_split('/[^\pL\pN]+/u', mb_strtolower($task), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_slice(array_values(array_filter(array_unique($words), function ($word) {
            return mb_strlen($word) >= 4 && !in_array($word, ['with', 'from', 'inside', 'during', 'work'], true);
        })), 0, 3);
        if (!$words) {
            return [];
        }
        $query = Ohs::query()->join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
            ->where('ohs.department', $department)->where('ohs.risk_status', 'Reviewed');
        foreach ($words as $word) {
            $query->whereRaw('LOWER(ohs.activity) LIKE ?', ['%'.$word.'%']);
        }
        return $query->orderByDesc('ohsrisk.id')->limit(5)->get(['ohs.activity', 'ohsrisk.hazards', 'ohsrisk.additional'])
            ->map(function ($row) {
                return [
                    'activity' => mb_substr(strip_tags((string) $row->activity), 0, 190),
                    'hazard' => mb_substr(strip_tags((string) $row->hazards), 0, 190),
                    'historical_proposed_controls' => mb_substr(strip_tags((string) $row->additional), 0, 250),
                ];
            })->all();
    }

    public function reportingTrend(int $department, ?int $division = null, ?int $area = null, ?array $sources = null): array
    {
        $end = now();
        $recentStart = $end->copy()->subDays(30);
        $previousStart = $end->copy()->subDays(60);
        $counts = [];

        foreach (['incident_reports' => 'Incidents', 'nearmiss' => 'Near misses', 'hseissues' => 'HSE observations'] as $table => $label) {
            if ($sources !== null && !in_array($table, $sources, true)) {
                continue;
            }
            $query = DB::table($table)->where('department', $department);
            if ($division) {
                $query->where('division_id', $division);
            }
            if ($area) {
                $query->where('area_id', $area);
            }
            if ($table !== 'incident_reports') {
                $query->whereIn('status', ['open', 'closed', 'closed after due']);
            }
            if ($table === 'hseissues') {
                $query->where('category', '!=', 'Near Miss');
            }
            $counts[$label] = [
                'recent' => (clone $query)->where('created_at', '>=', $recentStart)->where('created_at', '<', $end)->count(),
                'previous' => (clone $query)->where('created_at', '>=', $previousStart)->where('created_at', '<', $recentStart)->count(),
            ];
        }

        $rising = collect($counts)->filter(function ($count) {
            return $count['recent'] >= 3 && $count['recent'] >= $count['previous'] + 2;
        })->isNotEmpty();
        $assessments = Ohs::where('department', $department);
        if ($division) {
            $assessments->where('division_id', $division);
        }
        if ($area) {
            $assessments->where('area_id', $area);
        }
        $assessments->where(function ($query) use ($recentStart) {
            $query->whereNull('last_review_date')->orWhere('last_review_date', '<', $recentStart->toDateString());
        });
        $older = $rising ? (clone $assessments)->count() : 0;
        $candidates = $older ? $assessments->orderBy('last_review_date')->orderBy('id')->limit(8)
            ->get(['id', 'activity', 'last_review_date'])->map(function ($assessment) {
                return [
                    'activity' => $assessment->activity ?: 'Untitled assessment',
                    'url' => '/user/ohsrisk/assessments/'.$assessment->id,
                    'last_review' => $assessment->last_review_date,
                ];
            })->all() : [];

        return ['counts' => $counts, 'rising' => $rising, 'review_candidates' => $older,
            'candidates' => $candidates,
            'scope' => $area ? 'Selected subdivision' : ($division ? 'Selected division' : 'Selected department')];
    }
}
