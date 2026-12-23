<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StrategicObjectives
{
    public function ready(): bool
    {
        return Schema::hasTable('strategic_objectives') && Schema::hasColumn('objectives', 'strategic_objective_id');
    }

    public function choices()
    {
        return $this->ready()
            ? DB::table('strategic_objectives')->orderByDesc('planning_year')->orderBy('title')->get()->keyBy('id')
            : collect();
    }

    public function summary()
    {
        $strategies = $this->choices();
        if ($strategies->isEmpty()) return $strategies;

        $query = DB::table('objectives')->whereNotNull('strategic_objective_id');
        if (Schema::hasColumn('objectives','deleted_at')) $query->whereNull('deleted_at');
        $counts = $query->groupBy('strategic_objective_id')
            ->selectRaw("strategic_objective_id, COUNT(*) AS linked,
                SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN status IN ('Review Pending','Reviewed') THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END) AS closed")
            ->get()->keyBy('strategic_objective_id');

        return $strategies->map(function ($strategy) use ($counts) {
            $metrics = $counts->get($strategy->id);
            $strategy->linked = (int) ($metrics->linked ?? 0);
            $strategy->approved = (int) ($metrics->approved ?? 0);
            $strategy->pending = (int) ($metrics->pending ?? 0);
            $strategy->closed = (int) ($metrics->closed ?? 0);
            return $strategy;
        });
    }

    public function measurementCounts(array $strategyIds): array
    {
        if (!$strategyIds || !$this->ready()) return [];

        $linked = DB::table('objectives')->whereIn('strategic_objective_id',$strategyIds);
        if (Schema::hasColumn('objectives','deleted_at')) $linked->whereNull('deleted_at');
        $totals = (clone $linked)->groupBy('strategic_objective_id')
            ->selectRaw('strategic_objective_id, COUNT(*) AS linked')->pluck('linked','strategic_objective_id');
        $counts = [];
        foreach ($strategyIds as $id) {
            $counts[$id] = ['linked'=>(int) $totals->get($id,0),'measured'=>0,'not_measured'=>0,'met'=>0,'below'=>0];
        }
        if ($totals->isEmpty()) return $counts;

        $snapshot = app(ObjectiveInsightsService::class)->snapshot(['period'=>'all'],$linked->select('Oid'));
        foreach ($snapshot['rows'] as $row) {
            $id = $row['strategy_id'];
            if (!isset($counts[$id])) continue;
            if ($row['reported']) $counts[$id]['measured']++;
            if (in_array($row['outcome'],['met','below'],true)) $counts[$id][$row['outcome']]++;
        }
        foreach ($counts as $id => $metrics) {
            $counts[$id]['not_measured'] = $metrics['linked'] - $metrics['measured'];
        }

        return $counts;
    }

    public function title($id): ?string
    {
        return $id && Schema::hasTable('strategic_objectives')
            ? DB::table('strategic_objectives')->where('id',$id)->value('title')
            : null;
    }

    public function linkData(Request $request): array
    {
        if (!$this->ready() || !$request->exists('strategic_objective_id')) {
            return [];
        }

        $data = $request->validate(['strategic_objective_id'=>'nullable|integer|exists:strategic_objectives,id']);

        return ['strategic_objective_id' => $data['strategic_objective_id'] ?: null];
    }
}
