<?php

namespace App\Services;

use Carbon\Carbon;

class ObjectiveAnalysisMetrics
{
    private const PERIOD_MONTHS = ['Monthly' => 1, 'Quarterly' => 3, 'Half yearly' => 6, 'Yearly' => 12];

    public function isCurrent(array $row): bool
    {
        return in_array($row['cycle']['period'] ?? null, ['current', 'upcoming'], true);
    }

    public function isOpen(array $row): bool
    {
        return $row['stage'] !== 'Closed' && ($row['cycle']['lifecycle'] ?? 'open') === 'open';
    }

    public function periodEnd($report): ?Carbon
    {
        $months = self::PERIOD_MONTHS[$report->frequency ?? ''] ?? null;
        if (!$months) return null;

        $period = app(ObjectiveReportingPeriod::class);
        $key = $period->key($report);
        if ($months !== 12 && (empty($report->quarter) || (int) substr($key, 5, 2) === 0)) {
            $legacy = preg_replace('/[^a-z]/', '', strtolower((string) ($report->state ?? '')));
            $labels = ['firstquarter' => 'Q1', 'secondquarter' => 'Q2', 'thirdquarter' => 'Q3',
                'fourthquarter' => 'Q4', 'firsthalf' => 'H1', 'secondhalf' => 'H2'];
            if (!isset($labels[$legacy])) return null;
            $key = $period->key((object) ['year' => $report->year, 'quarter' => $labels[$legacy], 'frequency' => $report->frequency]);
        }

        $year = (int) substr($key, 0, 4);
        $month = (int) substr($key, 5, 2);
        if (!$year || !$month || ($months > 1 && $months < 12 && ($month - 1) % $months !== 0)) return null;

        return Carbon::createFromDate($year, $months === 12 ? 12 : $month, 1, 'Asia/Riyadh')
            ->addMonthsNoOverflow($months === 12 ? 0 : $months - 1)->endOfMonth();
    }

    public function missedPeriod($objective, array $cycle, $reports, Carbon $today): ?string
    {
        $months = self::PERIOD_MONTHS[$objective->frequency ?? ''] ?? null;
        $cycles = app(ObjectiveCycleService::class);
        $approved = $cycles->date($objective->approved_at ?? null);
        if (!$months || !$approved || ($cycle['lifecycle'] ?? null) !== 'open') return null;

        if (!empty($cycle['carried'])) $cycle = $cycles->bounds();
        if (empty($cycle['start']) || empty($cycle['end'])) return null;

        // Close each calendar reporting period on its final day. If the
        // objective ends mid-period, its last update is due on its end date.
        $asOf = $today->toDateString();
        $boundary = Carbon::parse(min($asOf, $cycle['end']), 'Asia/Riyadh');
        $endMonth = (int) ceil($boundary->month / $months) * $months;
        $periodEnd = $boundary->copy()->startOfMonth()->month($endMonth)->endOfMonth();
        $due = min($cycle['end'], $periodEnd->toDateString());
        if ($due >= $asOf) {
            $periodEnd->startOfMonth()->subMonthsNoOverflow($months)->endOfMonth();
            $due = $periodEnd->toDateString();
        }
        if ($due < max($cycle['start'], $approved)) return null;

        $expected = $periodEnd->toDateString();
        $reported = $reports->contains(function ($report) use ($objective, $expected) {
            return $report->frequency === $objective->frequency
                && is_numeric($report->achieved)
                && is_finite((float) $report->achieved)
                && optional($this->periodEnd($report))->toDateString() === $expected;
        });

        return $reported ? null : $due;
    }

    public function comparableMonthlyResults($objectives, $reports, Carbon $today): array
    {
        $latest = $today->copy()->startOfMonth()->subMonth()->format('Y-m');
        $previous = $today->copy()->startOfMonth()->subMonths(2)->format('Y-m');
        $outcomes = [$previous => [], $latest => []];
        $measurement = app(ObjectiveMeasurement::class);

        foreach ($reports as $report) {
            if ($report->frequency !== 'Monthly' || !is_numeric($report->achieved)) continue;
            $objective = $objectives->get($report->Oid);
            if (!$objective || $objective->status !== 'Approved') continue;
            $month = optional($this->periodEnd($report))->format('Y-m');
            if (!isset($outcomes[$month]) || isset($outcomes[$month][$report->Oid])) continue;
            $outcomes[$month][$report->Oid] = $measurement->outcome($objective, $report);
        }

        $isAssessed = function ($outcome) { return in_array($outcome, ['met', 'below'], true); };
        $pairs = array_intersect_key(array_filter($outcomes[$previous], $isAssessed), array_filter($outcomes[$latest], $isAssessed));
        if (!$pairs) return [];

        return [
            'previous' => $previous,
            'latest' => $latest,
            'assessed' => count($pairs),
            'previousMet' => count(array_filter($pairs, function ($outcome) { return $outcome === 'met'; })),
            'latestMet' => count(array_filter(array_intersect_key($outcomes[$latest], $pairs), function ($outcome) { return $outcome === 'met'; })),
        ];
    }

    public function trend($objectives, $reports)
    {
        $results = [];
        $measurement = app(ObjectiveMeasurement::class);
        foreach ($reports as $report) {
            $objective = $objectives->get($report->Oid);
            if (!$objective || $objective->status !== 'Approved' || !is_numeric($report->achieved) || !is_finite((float) $report->achieved)) continue;

            $period = optional($this->periodEnd($report))->format('Y-m');
            if (!$period || isset($results[$period][$report->Oid])) continue;
            $results[$period][$report->Oid] = $measurement->outcome($objective, $report);
        }

        return collect($results)->map(function ($outcomes) {
            $counts = array_count_values($outcomes);
            $met = $counts['met'] ?? 0;
            return ['met' => $met, 'assessed' => $met + ($counts['below'] ?? 0)];
        })->filter(fn ($period) => $period['assessed'] > 0)->sortKeysDesc()->take(12)->reverse();
    }
}
