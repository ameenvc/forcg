<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** One summary row per vendor; never hydrate all evaluation history for a list. */
class VendorEvaluationSummary
{
    public function history(\App\Vendor $vendor): array
    {
        $legacy = $vendor->histories()->where('is_deleted', false)->with('evaluatedByUser')
            ->where(function ($query) {
                $query->whereNotNull('approved_at')->orWhere('action_status', 'approved')
                    ->orWhere(function ($older) {
                        $older->where(fn ($state) => $state->whereNull('action_status')->orWhere('action_status', ''))
                            ->whereNotNull('overall_score');
                    });
            })->get();
        $cycles = Schema::hasTable('vendor_evaluation_cycles') ? DB::table('vendor_evaluation_cycles')
            ->where('vendor_id', $vendor->id)->orderBy('requested_at')->orderBy('id')->get() : collect();
        $decisions = $cycles->isNotEmpty() && Schema::hasTable('vendor_cycle_decisions')
            ? DB::table('vendor_cycle_decisions')->whereIn('cycle_id', $cycles->pluck('id'))->get()->keyBy('cycle_id') : collect();
        $approved = $decisions->where('decision', 'approved');
        $submissions = $approved->isNotEmpty() && Schema::hasTable('vendor_cycle_submissions')
            ? DB::table('vendor_cycle_submissions as submission')->leftJoin('users', 'users.id', '=', 'submission.submitted_by')
                ->whereIn('submission.cycle_id', $approved->keys())
                ->get(['submission.cycle_id', 'submission.notes', 'users.name'])->groupBy('cycle_id') : collect();
        $linked = $cycles->pluck('id')->flip();
        $sequence = $cycles->map(fn ($cycle) => ['cycle' => $cycle->id, 'legacy' => null, 'sort' => $this->historyTime($cycle->requested_at), 'id' => $cycle->id])
            ->concat($legacy->reject(fn ($row) => $linked->has($row->evaluation_cycle_id))
                ->map(fn ($row) => ['cycle' => null, 'legacy' => $row->id, 'sort' => $this->historyTime($row->evaluation_date ?? $row->approved_at), 'id' => $row->id]))
            ->sortBy(fn ($row) => sprintf('%020d:%s:%020d', $row['sort'], $row['cycle'] === null ? '0' : '1', $row['id']))->values();

        $cycleNumbers = [];
        $legacyNumbers = [];
        foreach ($sequence as $index => $row) {
            if ($row['cycle'] !== null) {
                $cycleNumbers[$row['cycle']] = $index + 1;
            } else {
                $legacyNumbers[$row['legacy']] = $index + 1;
            }
        }

        $rows = $legacy->reject(fn ($row) => $approved->has($row->evaluation_cycle_id))->map(function ($row) use ($cycleNumbers, $legacyNumbers) {
            return [
                'cycle' => $cycleNumbers[$row->evaluation_cycle_id] ?? $legacyNumbers[$row->id] ?? null,
                'date' => $row->evaluation_date ?? $row->approved_at,
                'period' => $row->evaluation_period,
                'evaluator' => $row->evaluatedByUser->name ?? $row->evaluated_by,
                'score' => $row->overall_score,
                'result' => $row->status,
                'notes' => null,
                'cycle_id' => null,
                'legacy_id' => $row->id,
            ];
        });
        foreach ($approved as $id => $decision) {
            $roles = $submissions->get($id, collect());
            $cycle = $cycles->firstWhere('id', $id);
            $rows->push([
                'cycle' => $cycleNumbers[$id],
                'date' => $decision->decided_at,
                'period' => \App\Helpers\SafetyDisplay::date($cycle->requested_at).' to '.\App\Helpers\SafetyDisplay::date($decision->decided_at),
                'evaluator' => $roles->pluck('name')->filter()->unique()->implode(', '),
                'score' => $decision->score,
                'result' => $decision->score === null ? null : \App\Http\Controllers\BaseController::calculateStatus($decision->score),
                'notes' => $roles->pluck('notes')->prepend($decision->reason)->filter()->unique()->implode("\n"),
                'cycle_id' => $id,
                'legacy_id' => null,
            ]);
        }
        $history = $rows->sortByDesc(fn ($row) => sprintf('%020d:%020d', $this->historyTime($row['date']), $row['cycle'] ?? 0))->values();

        return compact('history', 'cycleNumbers');
    }

    private function historyTime($date): int
    {
        return $date ? max(0, (int) strtotime((string) $date)) : 0;
    }

    public function firstApprovalDates(array $ids): array
    {
        $dates = [];
        if (!$ids) return $dates;

        if (Schema::hasColumn('vendorhistory', 'approved_at')) {
            $dates = DB::table('vendorhistory')->whereIn('vendor_id', $ids)->where('is_deleted', false)
                ->whereNotNull('approved_at')->groupBy('vendor_id')
                ->select('vendor_id')->selectRaw('MIN(approved_at) AS first_approval')
                ->pluck('first_approval', 'vendor_id')->all();
        }

        if (Schema::hasColumn('vendorhistory', 'action_status') && Schema::hasColumn('vendorhistory', 'evaluation_date')) {
            $hasLegacyScores = Schema::hasColumn('vendorhistory', 'overall_score');
            $legacy = DB::table('vendorhistory')->whereIn('vendor_id', $ids)->where('is_deleted', false)
                ->where(function ($query) use ($hasLegacyScores) {
                    $query->where('action_status', 'approved');
                    if ($hasLegacyScores) {
                        $query->orWhere(function ($older) {
                            $older->where(fn ($state) => $state->whereNull('action_status')->orWhere('action_status', ''))
                                ->whereNotNull('overall_score');
                        });
                    }
                })->whereNotNull('evaluation_date')->groupBy('vendor_id')
                ->select('vendor_id')->selectRaw('MIN(evaluation_date) AS first_approval')
                ->pluck('first_approval', 'vendor_id');
            foreach ($legacy as $id => $date) {
                $dates[$id] = min($dates[$id] ?? $date, $date);
            }
        }

        if (Schema::hasTable('vendor_cycle_decisions')) {
            $cycleDates = DB::table('vendor_cycle_decisions as decision')
                ->join('vendor_evaluation_cycles as cycle', 'decision.cycle_id', '=', 'cycle.id')
                ->whereIn('cycle.vendor_id', $ids)->where('decision.decision', 'approved')->groupBy('cycle.vendor_id')
                ->select('cycle.vendor_id')->selectRaw('MIN(decision.decided_at) AS first_approval')
                ->pluck('first_approval', 'cycle.vendor_id');

            foreach ($cycleDates as $id => $date) {
                $dates[$id] = min($dates[$id] ?? $date, $date);
            }
        }

        return $dates;
    }

    public function forVendors(array $ids): array
    {
        $result = [];
        $cycleDecisionsReady = Schema::hasTable('vendor_cycle_decisions');
        foreach (array_chunk(array_values(array_unique($ids)), 500) as $batch) {
            $dates = DB::table('vendorhistory')->whereIn('vendor_id', $batch)->where('is_deleted', false)
                ->select('vendor_id')->selectRaw('MAX(evaluation_date) AS evaluation_date')->groupBy('vendor_id');
            $latestIds = DB::table('vendorhistory as history')->joinSub($dates, 'latest_dates', function ($join) {
                $join->on('history.vendor_id', '=', 'latest_dates.vendor_id')
                    ->on('history.evaluation_date', '=', 'latest_dates.evaluation_date');
            })->where('history.is_deleted', false)->select('history.vendor_id')->selectRaw('MAX(history.id) AS history_id')->groupBy('history.vendor_id');
            $rows = DB::table('vendorhistory')->joinSub($latestIds, 'latest_history', function ($join) {
                $join->on('vendorhistory.id', '=', 'latest_history.history_id');
            })->get(['vendorhistory.vendor_id', 'vendorhistory.evaluation_date', 'vendorhistory.status']);
            foreach ($rows as $row) $result[$row->vendor_id] = $row;
            if ($cycleDecisionsReady) {
                $approved = DB::table('vendor_cycle_decisions as decision')->join('vendor_evaluation_cycles as cycle', 'decision.cycle_id', '=', 'cycle.id')
                    ->whereIn('cycle.vendor_id', $batch)->where('decision.decision', 'approved')
                    ->orderBy('decision.decided_at')->orderBy('cycle.id')
                    ->get(['cycle.vendor_id', 'decision.decided_at as evaluation_date', 'decision.score']);
                foreach ($approved as $row) {
                    if (isset($result[$row->vendor_id]) && $result[$row->vendor_id]->evaluation_date > $row->evaluation_date) continue;
                    $row->status = \App\Http\Controllers\BaseController::calculateStatus($row->score);
                    $result[$row->vendor_id] = $row;
                }
            }
        }
        return $result;
    }
}
