<?php

namespace App\Services;

use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QuarterlyChampionAwards
{
    public const TITLES = [
        'overall' => 'Overall CG Champion',
        'safety' => 'CG Safety Champion',
        'environment' => 'CG Environmental Champion',
        'quality' => 'CG Quality Champion',
    ];

    public const CONTRIBUTIONS = [
        'report' => ['Accepted report or hazard identification', 1],
        'review' => ['Evidence-based review or investigation contribution', 2],
        'outcome' => ['Verified control, corrective action or improvement', 3],
    ];

    private const SOURCES = [
        'risk' => ['Enterprise risk', 'riskmanagement', 'risks', 'Rid', '/user/riskmgmt/{id}/detail', '*'],
        'mitigation' => ['Risk mitigation', 'riskmanagement', 'mitigations', 'id', '/user/riskmgmt/mitigations/show/{id}', '*'],
        'opportunity' => ['Opportunity', 'opportunity', 'opportunity', 'id', '/user/opportunity/{id}/detail', '*'],
        'corrective' => ['Corrective action', 'correctiveaction', 'corrective', 'id', '/user/corrective/corrissues/{id}/detail', '*'],
        'audit' => ['Internal audit finding', 'auditmanagement', 'issues', 'id', '/user/actionsystem/{id}/detailopen', '*'],
        'observation' => ['HSE observation', 'hse', 'hseissues', 'id', '/user/hseobservation/records/{id}', 'safety'],
        'near-miss' => ['Near miss', 'nearmiss', 'nearmiss', 'id', '/user/nearmiss/records/{id}', 'safety'],
        'incident' => ['Incident investigation', 'incidentreport', 'incident_reports', 'id', '/user/operational/incident/records/{id}', 'safety'],
        'ohs' => ['OHS risk assessment', 'ohsrisk', 'ohsrisk', 'id', '/user/ohsrisk/masterlist', 'safety'],
        'ohs-assessment' => ['OHS assessment', 'ohsrisk', 'ohs', 'id', '/user/ohsrisk/assessments/{id}', 'safety'],
        'aspect' => ['Environmental assessment', 'enviaspects', 'environment', 'Eid', '/user/enviaspects/assessments/{id}', 'environment'],
        'energy' => ['Energy performance indicator', 'energyperformance', 'energy_enpis', 'id', '/user/energy-performance/{id}', 'environment'],
        'waste' => ['Waste transfer or disposal', 'wastemanagement', 'waste', 'id', '/user/waste/transferrequest', 'environment'],
        'objective' => ['Quality objective', 'objectives', 'objectives', 'Oid', '/user/objective/{id}/detail', 'quality'],
        'complaint' => ['Customer complaint', 'complaintmanagement', 'complaint', 'id', '/user/complaint/{id}/detail', 'quality'],
    ];

    public function ready(): bool
    {
        return Schema::hasTable('quarterly_champion_awards');
    }

    public function period(): string
    {
        $today = today('Asia/Riyadh');

        return $today->year.'-Q'.$today->quarter;
    }

    public function selectablePeriods(string $selected): array
    {
        $quarter = today('Asia/Riyadh')->startOfQuarter();
        $recent = collect(range(0, 3))->map(function ($offset) use ($quarter) {
            $date = $quarter->copy()->subMonths(3 * $offset);
            return $date->year.'-Q'.$date->quarter;
        });
        $recorded = $this->ready() ? DB::table('quarterly_champion_awards')
            ->whereNotNull('confirmed_at')->distinct()->pluck('period') : collect();

        return $recent->merge($recorded)->push($selected)->unique()->sortDesc()->values()->all();
    }

    public function suggestions(string $period, $flags, $viewer, ?int $employeeId = null, bool $system = false): array
    {
        if (!preg_match('/^([0-9]{4})-Q([1-4])$/D', $period, $parts)) return [];
        $start = Carbon::create((int) $parts[1], 1 + 3 * ((int) $parts[2] - 1), 1, 0, 0, 0, 'Asia/Riyadh');
        $end = min($start->copy()->addMonths(3), today('Asia/Riyadh')->addDay());

        return $start < $end ? app(ChampionEvidence::class)->quarterlyCandidates(
            $flags, $viewer, $start->toDateString(), $end->toDateString(), $employeeId, $system
        ) : [];
    }

    public function grantAutomatic($flags, ?string $period = null, bool $recalculate = false): int
    {
        if (!$flags || !$this->ready()) return 0;
        $period = $period ?? $this->period();
        if (!preg_match('/^([0-9]{4})-Q([1-4])$/D', $period, $parts)) return 0;
        $start = Carbon::create((int) $parts[1], 1 + 3 * ((int) $parts[2] - 1), 1, 0, 0, 0, 'Asia/Riyadh');
        $end = min($start->copy()->addMonths(3), today('Asia/Riyadh')->addDay());
        if ($start >= $end) return 0;

        return DB::transaction(function () use ($flags, $period, $start, $end, $recalculate) {
            // Serialize the entire tenant selection so concurrent runs use the same precedence.
            DB::table('modenadisable')->orderBy('id')->lockForUpdate()->first(['id']);
            $existing = DB::table('quarterly_champion_awards')->where('period', $period)
                ->whereNotNull('confirmed_at')->lockForUpdate()->get(['id', 'user_id', 'category', 'confirmed_by']);
            $automatic = $recalculate ? $existing->where('confirmed_by', 'system') : collect();
            $retained = $existing->whereNotIn('id', $automatic->pluck('id'));
            $excluded = array_fill_keys($retained->pluck('user_id')->all(), true);
            $filled = array_fill_keys($retained->pluck('category')->all(), true);
            $categories = array_diff_key(self::TITLES, $filled);
            if (!$categories) return 0;

            $selected = [];
            if (isset($categories['overall'])) {
                $overall = app(ChampionEvidence::class)->candidates(
                    $flags, null, null, null, null, [$start->toDateString(), $end->toDateString()]
                );
                foreach ($overall as $candidate) {
                    $id = $candidate['user_id'];
                    if (isset($excluded[$id])) continue;
                    $selected['overall'] = $candidate + [
                        'category' => 'overall', 'points' => $candidate['total'], 'record_count' => $candidate['total'],
                    ];
                    $excluded[$id] = true;
                    break;
                }
                // An unsuccessful Overall selection leaves any existing awards intact.
                if (!isset($selected['overall'])) return 0;
            }

            unset($categories['overall']);
            $suggestions = $categories ? $this->suggestions($period, $flags, null, null, true) : [];
            foreach ($categories as $category => $title) {
                foreach ($suggestions[$category] ?? [] as $candidate) {
                    $id = $candidate['user_id'];
                    if (isset($excluded[$id]) || $candidate['record_count'] < ChampionEvidence::MIN_RECORDS) continue;
                    $selected[$category] = $candidate + ['category' => $category];
                    $excluded[$id] = true;
                    break;
                }
            }

            $changed = 0;
            foreach ($automatic as $previous) {
                if ((int) ($selected[$previous->category]['user_id'] ?? 0) === (int) $previous->user_id) {
                    unset($selected[$previous->category]);
                    continue;
                }
                DB::table('quarterly_champion_awards')->where('id', $previous->id)->update([
                    'confirmed_at' => null, 'confirmed_by' => null, 'winner_key' => null, 'updated_at' => now(),
                ]);
                $changed++;
            }
            foreach ($selected as $candidate) {
                if (!$this->grantCandidate($period, $candidate)) {
                    throw new \RuntimeException('Champion awards changed during selection. Retry the award check.');
                }
                $changed++;
            }
            return $changed;
        });
    }

    private function grantCandidate(string $period, array $candidate): bool
    {
        return DB::transaction(function () use ($period, $candidate) {
            $id = $candidate['user_id'];
            // Use the same employee lock as the previous confirmation workflow.
            if (!User::whereKey($id)->where('approved', true)->lockForUpdate()->first(['id'])) return false;
            $quarter = DB::table('quarterly_champion_awards')->where('user_id', $id)->where('period', $period);
            if ((clone $quarter)->whereNotNull('confirmed_at')->lockForUpdate()->first(['id'])) return false;
            $records = $candidate['category'] === 'overall' ? $candidate['records'] : array_map(fn ($record) => [
                'source' => $record['award_source'], 'record_id' => $record['award_record_id'],
                'date' => $record['date'], 'contribution' => $record['award_kind'], 'reason' => $record['kind'],
            ], $candidate['records']);
            $now = now();
            $award = [
                'points' => $candidate['points'], 'evidence' => json_encode($records, JSON_THROW_ON_ERROR),
                'citation' => 'Automatically earned from '.$candidate['record_count'].' distinct verified records this quarter.',
                'winner_key' => $period.':'.$candidate['category'],
                'confirmed_by' => 'system', 'confirmed_at' => $now, 'updated_at' => $now,
            ];
            $nomination = (clone $quarter)->where('category', $candidate['category'])->first(['id']);
            if ($nomination) {
                DB::table('quarterly_champion_awards')->where('id', $nomination->id)->update($award);
            } else {
                DB::table('quarterly_champion_awards')->insert($award + [
                    'user_id' => $id, 'period' => $period, 'category' => $candidate['category'],
                    'nominated_by' => 'system', 'created_at' => $now,
                ]);
            }
            return true;
        });
    }

    public function dashboardAwards(?string $requestedPeriod = null)
    {
        if (!$this->ready()) return collect();
        $period = $this->period();
        $query = DB::table('quarterly_champion_awards as awards')->join('users', 'users.id', '=', 'awards.user_id')
            ->where('users.approved', true)->whereNull('users.deleted_at')->whereNotNull('awards.confirmed_at')
            ->whereIn('awards.category', array_keys(self::TITLES));
        $columns = ['awards.user_id', 'awards.category', 'awards.period', 'users.name'];
        if (Schema::hasColumn('users', 'profile_picture')) $columns[] = 'users.profile_picture';

        $latest = $requestedPeriod ?? ((clone $query)->where('awards.period', $period)->exists()
            ? $period : (clone $query)->where('awards.period', '<', $period)->max('awards.period'));

        return $query->where('awards.period', $latest)->orderByDesc('awards.confirmed_at')->limit(12)->get($columns);
    }

    public function sources($flags, $viewer): array
    {
        $permissions = app(RequestPermissions::class);
        $all = Auth::guard('admin')->check() || $permissions->allows($viewer, 'enable-all');

        return array_filter(self::SOURCES, function ($source) use ($flags, $viewer, $permissions, $all) {
            [, $module, $table, $id] = $source;
            $gate = config('module_directory.'.$module.'.0');

            return (int) ($flags->{$module} ?? 0) === 1
                && ($all || ($gate && $permissions->allows($viewer, $gate)))
                && Schema::hasTable($table) && Schema::hasColumn($table, $id);
        });
    }

    public function grantedAwards(string $period)
    {
        $columns = ['awards.*', 'users.name', 'users.deptid'];
        if (Schema::hasColumn('users', 'profile_picture')) $columns[] = 'users.profile_picture';
        return DB::table('quarterly_champion_awards as awards')
            ->join('users', 'users.id', '=', 'awards.user_id')
            ->where('awards.period', $period)->whereNotNull('awards.confirmed_at')
            ->where('users.approved', true)->whereNull('users.deleted_at')
            ->orderByDesc('awards.confirmed_at')->orderBy('awards.id')->get($columns);
    }

    public function currentRecipients(array $employeeIds): array
    {
        if (!$employeeIds || !$this->ready()) return [];

        return DB::table('quarterly_champion_awards')->where('period', $this->period())
            ->whereIn('user_id', $employeeIds)->whereIn('category', array_keys(self::TITLES))
            ->whereNotNull('confirmed_at')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }

    public function ownAwards(int $userId)
    {
        if (!$this->ready()) return collect();

        return DB::table('quarterly_champion_awards')->where('user_id', $userId)->whereNotNull('confirmed_at')
            ->orderByDesc('confirmed_at')->limit(20)->get(['category', 'period', 'confirmed_at', 'confirmed_by']);
    }

}
