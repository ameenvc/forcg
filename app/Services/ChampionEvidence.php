<?php

namespace App\Services;

use App\User;
use App\Services\MyBoard\MyBoardService;
use App\Services\MyBoard\AchievementEvidenceScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ChampionEvidence
{
    public const DAYS = 90;
    public const MIN_RECORDS = 5;

    public function __construct(MyBoardService $dates, RequestPermissions $permissions)
    {
        $this->dates = $dates;
        $this->permissions = $permissions;
    }

    private $dates;
    private $permissions;
    private $opportunityTypes;
    private $riskGroups;

    public function window(): array
    {
        $today = today('Asia/Riyadh');

        return [$today->copy()->subDays(self::DAYS - 1)->toDateString(), $today->copy()->addDay()->toDateString()];
    }

    private function availableSources($flags, $viewer, ?array $definitions = null, bool $system = false): array
    {
        $sources = [];
        $modules = config('my_board.modules', []);
        $all = $system || Auth::guard('admin')->check() || $this->permissions->allows($viewer, 'enable-all');
        foreach (($definitions ?? (config('my_board.sources', []) + config('my_board.achievement_sources', []))) as $source) {
            $module = $source['module'];
            $gate = config('module_directory.'.$module.'.0');
            if (!isset($modules[$module]) || (int) ($flags->$module ?? 0) !== 1
                || (!$all && (!$gate || !$this->permissions->allows($viewer, $gate)))
                || (empty($source['path']) && empty($source['champion_route']))) {
                continue;
            }
            if (!empty($source['champion_route']) && !Route::has($source['champion_route'])) {
                continue;
            }
            $events = array_filter(array_merge($source['events'] ?? [], $source['champion_events'] ?? []),
                fn ($event) => ($event['score'] ?? $source['score']) && in_array($event['identity'], ['id','email','employeeid'], true));
            if (!$events || !Schema::hasTable($source['table'])) {
                continue;
            }
            $columns = Schema::getColumnListing($source['table']);
            if (!in_array($source['id'], $columns, true)) {
                continue;
            }
            $events = array_filter($events, fn ($event) => !array_diff(array_merge([$event['field'], $event['date']], array_keys(($event['conditions'] ?? []) + ($event['conditions_in'] ?? []))), $columns));
            if ($events) {
                $sources[] = $source + ['module_name'=>$modules[$module][0], 'verified_events'=>$events, 'columns'=>$columns];
            }
        }

        return $sources;
    }

    public function modules($flags, $viewer): array
    {
        $modules = array_column($this->availableSources($flags, $viewer), 'module_name', 'module');
        if ($this->followUpSources($flags, $viewer)) {
            $modules['managementreview'] = 'Management Review';
        }

        return $modules;
    }

    public function candidates($flags, $viewer, ?string $department = null, ?string $module = null, ?User $person = null, ?array $period = null): array
    {
        [$start, $end] = $period ?? $this->window();
        $sources = $this->availableSources($flags, $viewer, null, $period !== null);
        if ($module !== null) {
            $sources = array_filter($sources, fn ($source) => $source['module'] === $module);
        }
        $followUpSources = $module === null || $module === 'managementreview' ? $this->followUpSources($flags, $viewer, $period !== null) : [];
        if (!$sources && !$followUpSources) {
            return [];
        }

        $employees = User::query()->where('approved', 1)
            ->when($department !== null, fn ($query) => $query->where('deptid', $department))
            ->when($person !== null, fn ($query) => $query->whereKey($person->id))
            ->get(array_merge(['id','name','email','employeeid','deptid','approved'],
                Schema::hasColumn('users', 'profile_picture') ? ['profile_picture'] : []));
        $identities = $this->identities($employees);

        $verified = [];
        foreach ($sources as $source) {
            $this->collect($source, $start, $end, $identities, $verified, $person !== null);
        }

        $this->collectFollowUp($followUpSources, $start, $end, $identities['id'], $verified, $person);

        $quarterlyRecipients = $period === null ? array_flip(app(QuarterlyChampionAwards::class)->currentRecipients($employees->pluck('id')->all())) : [];
        $candidates = [];
        foreach ($employees as $employee) {
            if (isset($quarterlyRecipients[$employee->id])) continue;
            $records = $verified[$employee->id] ?? [];
            if (count($records) < self::MIN_RECORDS) {
                continue;
            }
            usort($records, fn ($a, $b) => strcmp($b['date'], $a['date']));
            $modules = array_count_values(array_column($records, 'module'));
            $reasons = array_count_values(array_column($records, 'kind'));
            if ($period === null && $person === null && $department === null && $module === null) {
                app(EmployeeAvatarBadges::class)->syncChampion($employee, ['records' => $records]);
            }
            $candidates[] = [
                'user_id'=>$employee->id, 'avatar_url'=>$this->avatarUrl($employee->profile_picture),
                'name'=>$employee->name, 'department'=>$employee->deptid ?: 'Unassigned',
                'total'=>count($records), 'modules'=>$modules, 'reasons'=>$reasons,
                'on_time'=>count(array_filter($records, fn ($record) => ($record['on_time'] ?? null) === true)),
                'dated_actions'=>count(array_filter($records, fn ($record) => isset($record['on_time']))),
                'records'=>array_slice($records, 0, 8),
                'badges'=>count($modules) >= 2 ? ['CG Champion', 'Cross-module contributor'] : ['CG Champion'],
            ];
        }
        usort($candidates, fn ($a, $b) => ($b['total'] <=> $a['total']) ?: strcasecmp($a['name'], $b['name']) ?: ($a['user_id'] <=> $b['user_id']));

        return $candidates;
    }

    private function identities($employees): array
    {
        // A legacy employee ID or email must identify one account across the company.
        $identities = ['id'=>$employees->keyBy('id')->all()];
        foreach (['employeeid','email'] as $field) {
            $duplicates = DB::table('users')->whereNotNull($field)
                ->groupByRaw('LOWER(TRIM('.$field.'))')->havingRaw('COUNT(*) > 1')
                ->selectRaw('LOWER(TRIM('.$field.')) AS identity_value')->pluck('identity_value')->all();
            $identities[$field] = $employees->filter(function ($employee) use ($field, $duplicates) {
                $value = mb_strtolower(trim((string) $employee->{$field}));
                return $value !== '' && !in_array($value, $duplicates, true);
            })->keyBy(fn ($employee) => mb_strtolower(trim($employee->{$field})))->all();
        }


        return $identities;
    }

    public function quarterlyCandidates($flags, $viewer, string $from, string $through, ?int $employeeId = null, bool $system = false): array
    {
        $definitions = config('quarterly_champions.record_sources', []);
        $base = config('my_board.sources', []);
        foreach (config('quarterly_champions.sources', []) as $key => $rule) {
            if (!isset($base[$key])) continue;
            $definitions[] = $rule + array_replace($base[$key], [
                'champion_events' => array_merge($base[$key]['champion_events'] ?? [], array_map(
                    fn ($event) => ['score' => true] + $event, $rule['extra_events'] ?? []
                )),
            ]);
        }
        foreach (config('quarterly_champions.assessment_sources', []) as $rule) {
            $definitions[] = $rule + [
                'table' => 'assessment_workflow_events', 'id' => 'id', 'parent_id' => 'assessment_id',
                'title' => [], 'reference' => [], 'score' => true,
                'events' => [[
                    'field' => 'actor_id', 'identity' => 'id', 'date' => 'occurred_at', 'kind' => 'review',
                    'label' => 'Accepted assessment review',
                    'conditions_in' => ['stage' => ['initial', 'secondary', 'periodic', 'approval'], 'outcome' => $rule['outcome']],
                ]],
            ];
        }

        $sources = $this->availableSources($flags, $viewer, $definitions, $system);
        if (!$sources) return [];
        $employees = User::where('approved', true)->when($employeeId !== null, fn ($query) => $query->whereKey($employeeId))
            ->get(['id', 'name', 'email', 'employeeid', 'deptid']);
        $identities = $this->identities($employees);
        $records = [];
        foreach ($sources as $source) {
            $this->collect($source, $from, $through, $identities, $records, $employeeId !== null);
        }

        $candidates = [];
        foreach ($employees as $employee) {
            $groups = collect($records[$employee->id] ?? [])->groupBy('award_category');
            foreach ($groups as $category => $evidence) {
                $ordered = $evidence->sortByDesc(fn ($record) => [$record['award_points'], $record['date']])->take(10)->values();
                $candidates[$category][] = [
                    'user_id' => $employee->id, 'name' => $employee->name, 'department' => $employee->deptid,
                    'points' => $evidence->sum('award_points'), 'record_count' => $evidence->count(), 'records' => $ordered->all(),
                ];
            }
        }
        foreach ($candidates as &$rows) {
            usort($rows, fn ($a, $b) => ($b['points'] <=> $a['points']) ?: ($b['record_count'] <=> $a['record_count'])
                ?: strcasecmp($a['name'], $b['name']) ?: ($a['user_id'] <=> $b['user_id']));
        }
        unset($rows);

        return $candidates;
    }

    private function awardCategory(array $source, $row): ?string
    {
        if (isset($source['award_category'])) return $source['award_category'];
        $tag = $source['award_tag'];
        $aliases = config('quarterly_champions.tag_categories', []);
        if ($tag === 'opportunity') {
            if (strtolower(trim((string) ($row->ohs ?? ''))) === 'yes') return 'safety';
            $types = $this->opportunityTypes ?? ($this->opportunityTypes = Schema::hasColumns('opportunity_types', ['id', 'name'])
                ? DB::table('opportunity_types')->pluck('name', 'id')->all() : []);
            $names = array_map(fn ($id) => $types[trim($id)] ?? '', explode(',', (string) ($row->type ?? '')));
        } elseif ($tag === 'mitigation-risk') {
            $this->riskGroups = $this->riskGroups ?? (Schema::hasColumns('risks', ['Rid', 'riskgroup'])
                && Schema::hasColumn('mitigations', 'risk_id')
                ? DB::table('risks')->when(Schema::hasColumn('risks', 'deleted_at'), fn ($query) => $query->whereNull('deleted_at'))
                    ->whereIn('Rid', DB::table('mitigations')->select('risk_id'))->pluck('riskgroup', 'Rid')->all()
                : []);
            $names = [$this->riskGroups[$row->risk_id ?? 0] ?? ''];
        } else {
            $names = [(string) ($row->{$tag} ?? '')];
        }
        $names = array_map(fn ($name) => mb_strtolower(trim($name)), $names);
        $matches = array_filter($aliases, fn ($values) => array_intersect($values, $names));

        return count($matches) === 1 ? array_key_first($matches) : null;
    }

    public function forEmployee($flags, $actor): ?array
    {
        if (!$actor instanceof User) return null;

        if (app(QuarterlyChampionAwards::class)->ready()) return null;

        $champion = $this->candidates($flags, $actor, null, null, $actor)[0] ?? null;
        app(EmployeeAvatarBadges::class)->syncChampion($actor, $champion);

        return $champion;
    }

    public function claimWelcome(User $employee): bool
    {
        $key = 'michael.champion_welcome.'.$employee->id;
        $day = today('Asia/Riyadh')->toDateString();
        if (session()->get($key) === $day) {
            return false;
        }
        session()->put($key, $day);

        return true;
    }

    private function avatarUrl(?string $picture): string
    {
        return $picture && basename($picture) === $picture && is_file(public_path('storage/profile/'.$picture))
            ? asset('storage/profile/'.$picture)
            : asset('media/avatars/avatar10.jpg');
    }

    private function collect(array $source, string $start, string $end, array $identities, array &$verified, bool $personal): void
    {
        $base = DB::table($source['table']);
        if (!AchievementEvidenceScope::apply($base, $source)) return;
        $columns = $source['columns'];
        foreach (['deleted_at', 'archived_at', 'audit_archived_at'] as $field) {
            if (in_array($field, $columns, true)) $base->whereNull($field);
        }
        if (in_array('is_deleted', $columns, true)) {
            $base->where(fn ($query) => $query->whereNull('is_deleted')->orWhere('is_deleted', false));
        }
        foreach ($source['conditions'] ?? [] as $field => $value) {
            if (!in_array($field, $columns, true)) return;
            $base->where($field, $value);
        }
        foreach ($source['condition_not'] ?? [] as $field => $value) {
            if (!in_array($field, $columns, true)) return;
            $base->where($field, '<>', $value);
        }
        if (isset($source['champion_category'])) {
            if (!in_array('category', $columns, true)) return;
            $base->where('category', $source['champion_category']);
        }
        foreach ($source['verified_events'] as $event) {
            $query = clone $base;
            foreach ($event['conditions'] ?? [] as $field => $value) $query->where($field, $value);
            foreach ($event['conditions_in'] ?? [] as $field => $values) $query->whereIn($field, $values);
            $date = $event['date'];
            $actor = $event['field'];
            if (!$identities[$event['identity']]) continue;
            if ($personal) {
                $query->whereRaw('LOWER(TRIM('.$actor.')) = ?', [(string) array_key_first($identities[$event['identity']])]);
            }
            $fields = array_values(array_intersect(array_unique(array_merge(
                [$source['id'], $source['parent_id'] ?? '', $date, $actor, $source['award_tag'] ?? '', 'ohs', 'type', 'risk_id'], $source['reference'], $source['title'], $event['due'] ?? []
            )), $columns));
            // ISO values sort directly. Check both calendar years for legacy DD-MM-YYYY and DD/MM/YYYY.
            $years = array_values(array_unique([substr($start, 0, 4), substr($end, 0, 4)]));
            $query->whereNotNull($actor)->where(function ($range) use ($date, $start, $end, $years) {
                $range->where(fn ($iso) => $iso->where($date, '>=', $start)->where($date, '<', $end));
                foreach ($years as $year) {
                    $range->orWhere($date, 'like', '__-__-'.$year.'%')->orWhere($date, 'like', '__/__/'.$year.'%');
                }
            });
            foreach ($query->select($fields)->cursor() as $row) {
                $person = $identities[$event['identity']][mb_strtolower(trim((string) $row->{$actor}))] ?? null;
                $at = $this->dates->date($row->{$date});
                if (!$person || !$at || $at->toDateString() < $start || $at->toDateString() >= $end) continue;
                $id = (int) $row->{$source['id']};
                if ($id < 1) continue;
                $parent = $source['parent_id'] ?? null;
                $evidenceId = isset($source['evidence_parent']) ? (int) $row->{$parent} : $id;
                $key = ($source['evidence_parent'][0] ?? $source['table']).':'.$evidenceId;
                $dueDate = null;
                foreach ($event['due'] ?? [] as $field) {
                    $dueDate = $this->dates->date($row->{$field} ?? null);
                    if ($dueDate) break;
                }
                $extra = [];
                if (isset($source['award_source'])) {
                    $category = $this->awardCategory($source, $row);
                    if ($category === null) continue;
                    $kind = $event['kind'] === 'report' ? 'report' : (in_array($event['kind'], ['closure', 'verified closure'], true) ? 'outcome' : 'review');
                    $points = QuarterlyChampionAwards::CONTRIBUTIONS[$kind][1];
                    $case = ($source['award_tag'] ?? null) === 'mitigation-risk' ? 'risks:'.$row->risk_id : $key;
                    $key = $category.':'.$case;
                    $extra = ['award_category' => $category, 'award_source' => $source['award_source'],
                        'award_record_id' => $evidenceId, 'award_kind' => $kind, 'award_points' => $points];
                    $previous = $verified[$person->id][$key]['award_points'] ?? 0;
                    if ($previous > $points || ($previous === $points
                        && ($verified[$person->id][$key]['date'] ?? '') >= $at->toDateString())) continue;
                } elseif (($verified[$person->id][$key]['date'] ?? '') >= $at->toDateString()) continue;
                $path = $source['champion_route'] ?? null;
                $verified[$person->id][$key] = $extra + [
                    'module'=>$source['module_name'], 'module_key'=>$source['module'], 'kind'=>$event['label'] ?? $event['kind'], 'date'=>$at->toDateString(),
                    'on_time'=>$dueDate ? $at->toDateString() <= $dueDate->toDateString() : null,
                    'title'=>$this->firstText($row, $source['title']) ?: $source['module_name'].' record',
                    'reference'=>$this->firstText($row, $source['reference']) ?: '#'.$evidenceId,
                    'url'=>$path ? route($path, ($source['champion_parameters'] ?? []) + ['id'=>$id])
                        : url(str_replace(['{id}','{parent_id}'], [$id, $parent ? (int) ($row->{$parent} ?? $id) : $id], $source['path'])),
                ];
            }
        }
    }

    private function followUpSources($flags, $viewer, bool $system = false): array
    {
        if ((int) ($flags->managementreview ?? 0) !== 1 || (!$system && !Auth::guard('admin')->check()
            && !$this->permissions->allows($viewer, 'management-all-pages')
            && !$this->permissions->allows($viewer, 'enable-all'))) {
            return [];
        }

        $sources = [];
        foreach (['management_direct_reviews'=>['action','title'], 'management_review_decisions'=>['decision','schedule_id']] as $table => $extra) {
            if (Schema::hasTable($table) && Schema::hasColumns($table, array_merge($extra,
                ['id','owner_id','due_date','completed_at','effectiveness_checked_at','effectiveness_result']))) {
                $sources[$table] = $extra[0];
            }
        }
        return $sources;
    }

    private function collectFollowUp(array $sources, string $start, string $end, array $owners, array &$verified, ?User $person): void
    {
        foreach ($sources as $table => $actionField) {
            $query = DB::table($table)->whereNotNull('owner_id')->whereNotNull('completed_at')
                ->where('effectiveness_result', 'like', 'Effective · %')
                ->where('effectiveness_checked_at', '>=', $start)->where('effectiveness_checked_at', '<', $end)
                ->when($person !== null, fn ($rows) => $rows->where('owner_id', $person->id));
            foreach ($query->cursor() as $row) {
                if (!isset($owners[$row->owner_id]) || !trim((string) $row->{$actionField})) continue;
                $verifiedAt = $this->dates->date($row->effectiveness_checked_at);
                $completedAt = $this->dates->date($row->completed_at);
                if (!$verifiedAt || !$completedAt || $completedAt->gt($verifiedAt)) continue;
                $due = $this->dates->date($row->due_date);
                $direct = $table === 'management_direct_reviews';
                $verified[$row->owner_id][$table.':'.$row->id] = [
                    'module'=>'Management Review', 'module_key'=>'managementreview', 'kind'=>'verified action', 'date'=>$verifiedAt->toDateString(),
                    'title'=>\Illuminate\Support\Str::limit($row->{$actionField}, 160),
                    'reference'=>($direct ? 'Action #' : 'Decision #').$row->id,
                    'url'=>$direct ? route('management.actions', ['source'=>'direct', 'action_id'=>$row->id])
                        : route('management.recordminutes', $row->schedule_id).'#decision-'.$row->id,
                    'on_time'=>$due ? $completedAt->toDateString() <= $due->toDateString() : null,
                ];
            }
        }
    }

    private function firstText($row, array $fields): string
    {
        foreach ($fields as $field) {
            $value = trim((string) ($row->{$field} ?? ''));
            if ($value !== '') return $value;
        }
        return '';
    }
}
