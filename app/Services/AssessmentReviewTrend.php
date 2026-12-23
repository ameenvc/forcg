<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssessmentReviewTrend
{
    public static function summary($parents, bool $environmental, string $created): array
    {
        $table = $environmental ? 'environment' : 'ohs';
        $id = $environmental ? 'Eid' : 'id';
        $query = (clone $parents)->whereRaw("$created IS NOT NULL")->selectRaw("$created AS created")
            ->addSelect("$table.reviewed_at as recorded_review");
        if (Schema::hasTable('assessment_workflow_events')) {
            $query->selectSub(DB::table('assessment_workflow_events as events')
                ->whereColumn('events.assessment_id', "$table.$id")
                ->where('events.module', $environmental ? 'aspects' : 'ohs')
                ->where('events.stage', 'initial')
                ->whereIn('events.outcome', ['Reviewed', 'Rejected'])
                ->selectRaw('MIN(events.occurred_at)'), 'initial_review');
        }

        return self::byYear($query->cursor(), today()->toDateString());
    }

    public static function byYear(iterable $assessments, string $asOf): array
    {
        $years = [];
        $utc = new \DateTimeZone('UTC');
        foreach ($assessments as $assessment) {
            $created = self::validDate($assessment->created);
            if ($created === null || $created > $asOf) {
                continue;
            }
            $year = substr($created, 0, 4);
            $years[$year] = $years[$year] ?? ['total' => 0, 'days' => []];
            $years[$year]['total']++;
            $reviewed = self::validDate($assessment->initial_review ?? $assessment->recorded_review);
            if ($reviewed !== null && $reviewed >= $created && $reviewed <= $asOf) {
                $start = new \DateTimeImmutable($created, $utc);
                $years[$year]['days'][] = $start->diff(new \DateTimeImmutable($reviewed, $utc))->days;
            }
        }

        ksort($years);
        $rows = [];
        foreach ($years as $year => $data) {
            $days = collect($data['days']);
            $reviewed = $days->count();
            $total = $data['total'];
            $rows[] = [
                'year' => (string) $year,
                'total' => $total,
                'reviewed' => $reviewed,
                'coverage' => round(100 * $reviewed / $total, 1),
                'average' => $reviewed ? round($days->avg(), 1) : null,
                'median' => $reviewed ? round($days->median(), 1) : null,
            ];
        }

        return $rows;
    }

    public static function validDate(?string $value): ?string
    {
        $date = substr(trim($value ?? ''), 0, 10);
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/D', $date)) {
            $date = implode('-', array_reverse(explode('-', $date)));
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return $date;
    }
}
