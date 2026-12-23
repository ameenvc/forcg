<?php

namespace App\Services;

use App\Changecategory;
use App\ContextCrs;
use App\Departments;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContextRegister
{
    public const MODULE_NAME = 'Enterprise Profile & Scope';

    public const ANALYSIS_NAME = 'Analysis';

    public const CHANGE_LOG_NAME = 'Change Management';

    public const PARTY_TYPES = ['internal' => 'Internal', 'external' => 'External'];

    private const REGISTER_PREFIXES = [
        'issues' => 'ISS-',
        'parties' => 'IPR-',
        'changes' => 'MOC-',
    ];

    public const PAGES = [
        'overview' => ['Context', 'user.context.overview', 'layers'],
        'issues' => ['Issue Register', 'user.context.overview', 'list', 'Add issue', '/user/context/addissue'],
        'parties' => ['Interested Party Register', 'user.context.parties', 'users', 'Add interested party', '/user/context/addparty'],
        'changes' => [self::CHANGE_LOG_NAME, 'change-log.index', 'clipboard', 'Raise change request', '/user/change-log/create'],
        'analysis' => [self::ANALYSIS_NAME, 'user.context.analysis', 'chart'],
        'change-analysis' => [self::ANALYSIS_NAME, 'change-log.analysis', 'chart'],
    ];

    public static function moduleName(string $kind): string
    {
        return in_array($kind, ['changes', 'change-analysis'], true) ? self::CHANGE_LOG_NAME : self::MODULE_NAME;
    }

    public static function recordUrl(string $kind, $id): string
    {
        return $kind === 'changes' ? route('change-log.record', $id) : route('user.context.record', ['kind' => $kind, 'id' => $id]);
    }

    public static function exportUrl(string $kind, string $format, array $filters): string
    {
        return $kind === 'changes'
            ? route('change-log.export', ['format' => $format] + $filters)
            : route('user.context.export', ['kind' => $kind, 'format' => $format] + $filters);
    }

    public const RELATIONS = [
        'severity', 'initiatorBy', 'departmentDetails', 'priorityDetails', 'reviewedBy',
        'approvedBy', 'approver', 'reviewer', 'closedBy', 'postedByDetails',
    ];

    public function query(string $kind, Request $request)
    {
        switch ($kind) {
            case 'issues':
                $query = app(ContextIssueLinks::class)->addCounts(DB::table('context_issues')->select('context_issues.*'));
                if ($request->boolean('management_decision')) {
                    $query->whereRaw("LOWER(TRIM(COALESCE(context_issues.status, ''))) <> 'closed'");
                }
                $fields = ['issueid', 'title', 'issue', 'purpose', 'monitoring', 'accountability'];
                $sorts = ['id' => 'id', 'title' => 'title', 'status' => 'status'];
                break;
            case 'parties':
                $query = DB::table('context_parties')->select('context_parties.*')->selectSub(
                    DB::table('context_partiesreqs')->selectRaw('count(*)')->whereColumn('context_partiesreqs.Cid', 'context_parties.Cid'),
                    'requirement_count'
                );
                $fields = ['partyid', 'intr_party', 'purpose'];
                $sorts = ['id' => 'Cid', 'title' => 'intr_party', 'status' => 'status'];
                break;
            case 'changes':
                $query = ContextCrs::with(self::RELATIONS);
                $fields = ['crid', 'title', 'scope', 'reason', 'risk_identified', 'changing_product'];
                $sorts = ['id' => 'id', 'title' => 'title', 'status' => 'status', 'department' => 'department'];
                break;
            default:
                abort(404);
        }

        $search = $this->parameter($request, 'q');
        if ($search !== '') {
            $like = '%'.$search.'%';
            $idColumn = $sorts['id'];
            $prefix = self::REGISTER_PREFIXES[$kind];
            $referencePrefix = $kind === 'issues' ? '(?:'.$prefix.'|ISSUE-)' : $prefix;
            $query->where(function ($query) use ($fields, $like, $kind, $search, $idColumn, $referencePrefix) {
                foreach ($fields as $field) {
                    $query->orWhere($field, 'like', $like);
                }
                if ($kind === 'parties') {
                    $query->orWhereExists(function ($requirements) use ($like) {
                        $requirements->selectRaw('1')->from('context_partiesreqs')
                            ->whereColumn('context_partiesreqs.Cid', 'context_parties.Cid')
                            ->where(function ($requirements) use ($like) {
                                $requirements->where('reqip', 'like', $like)
                                    ->orWhere('monitoring', 'like', $like)->orWhere('accountability', 'like', $like);
                            });
                    });
                }
                if ($kind === 'changes') {
                    $query->orWhereHas('initiatorBy', function ($owner) use ($like) {
                        $owner->where('name', 'like', $like);
                    });
                }
                if (ctype_digit($search)) {
                    $query->orWhere($idColumn, (int) $search);
                } elseif (preg_match('/^'.$referencePrefix.'0*([1-9][0-9]*)$/i', $search, $reference)) {
                    $query->orWhere($idColumn, $reference[1]);
                }
            });
        }

        foreach ($kind === 'changes' ? ['status', 'department', 'priority', 'action_status'] : ['status', 'bias'] as $filter) {
            if ($kind === 'parties' && $filter === 'bias') {
                continue;
            }
            $value = $this->parameter($request, $filter);
            if ($value !== '') {
                $query->whereRaw("COALESCE(TRIM($filter), '') = ?", [$value === '__empty' ? '' : $value]);
            }
        }

        $filter = $kind === 'changes' ? 'category' : 'type';
        $value = $this->parameter($request, $filter);
        if ($value !== '') {
            [$condition, $bindings] = $this->listFilter($kind, $filter, $value);
            $query->whereRaw($condition, $bindings);
        }

        if ($kind !== 'changes') {
            $this->applyContextFilters($query, $kind, $request);
        }

        $key = $this->parameter($request, 'sort');
        $id = $sorts['id'];
        $sort = $sorts[$key] ?? $id;
        $query->orderBy($sort, $this->parameter($request, 'direction') === 'asc' ? 'asc' : 'desc');

        return $sort === $id ? $query : $query->orderByDesc($id);
    }

    private function applyContextFilters($query, string $kind, Request $request): void
    {
        if ($kind === 'issues') {
            $purpose = $this->parameter($request, 'purpose');
            if ($purpose !== '') {
                [$condition, $bindings] = $this->listFilter($kind, 'purpose', $purpose);
                $query->whereRaw($condition, $bindings);
            }
            $accountability = $this->parameter($request, 'accountability');
            if ($accountability !== '') {
                $query->whereRaw("COALESCE(TRIM(accountability), '') = ?", [$accountability === '__empty' ? '' : $accountability]);
            }
            $significance = $this->parameter($request, 'significance');
            if ($significance !== '' && Schema::hasColumn('context_issues', 'significance')) {
                $query->whereRaw("COALESCE(TRIM(significance), '') = ?", [$significance === '__empty' ? '' : $significance]);
            }
        } else {
            $coverage = $this->parameter($request, 'requirements');
            if (in_array($coverage, ['recorded', 'missing'], true)) {
                $method = $coverage === 'recorded' ? 'whereExists' : 'whereNotExists';
                $query->$method(function ($requirements) {
                    $this->partyRequirementRows($requirements)->whereRaw("TRIM(COALESCE(reqip, '')) <> ''");
                });
            }
            $this->filterPartyRequirements($query, $request);
        }

        $review = $this->parameter($request, 'review');
        if ($kind === 'issues' && isset(ContextReview::WINDOWS[$review]) && Schema::hasColumn('context_issues', 'next_review_on')) {
            app(ContextReview::class)->filter($query, $review, 'context_issues.next_review_on');
        }
    }

    private function filterPartyRequirements($query, Request $request): void
    {
        $accountability = $this->parameter($request, 'accountability');
        $applicability = Schema::hasColumn('context_partiesreqs', 'applicability')
            ? $this->parameter($request, 'applicability') : '';
        $review = $this->parameter($request, 'review');
        $hasReviewFilter = isset(ContextReview::WINDOWS[$review]) && Schema::hasColumn('context_partiesreqs', 'next_review_on');
        if ($accountability === '' && $applicability === '' && !$hasReviewFilter) {
            return;
        }

        $query->whereExists(function ($requirements) use ($accountability, $applicability, $review, $hasReviewFilter) {
            $requirements = $this->partyRequirementRows($requirements);
            foreach (['accountability' => $accountability, 'applicability' => $applicability] as $column => $value) {
                if ($value !== '') {
                    $requirements->whereRaw("COALESCE(TRIM($column), '') = ?", [$value === '__empty' ? '' : $value]);
                }
            }
            if ($hasReviewFilter) {
                app(ContextReview::class)->filter($requirements, $review, 'context_partiesreqs.next_review_on');
            }
        });
    }

    private function partyRequirementRows($query)
    {
        return $query->selectRaw('1')->from('context_partiesreqs')
            ->whereColumn('context_partiesreqs.Cid', 'context_parties.Cid');
    }

    private function listFilter(string $kind, string $column, string $value): array
    {
        if ($value === '__empty') {
            return ["COALESCE(TRIM($column), '') = ''", []];
        }

        $value = str_replace(' ', '', $value);
        $field = "REPLACE($column, ' ', '')";
        if ($kind === 'parties' && $column === 'type' && isset(self::PARTY_TYPES[strtolower($value)])) {
            $value = strtolower($value);
            $field = "LOWER($field)";
        }
        $escaped = strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']);

        return [
            "($field = ? OR $field LIKE ? ESCAPE '!' OR $field LIKE ? ESCAPE '!' OR $field LIKE ? ESCAPE '!')",
            [$value, $escaped.',%', '%,'.$escaped.',%', '%,'.$escaped],
        ];
    }

    public function typeCounts(string $kind, array $types): array
    {
        $query = DB::table($kind === 'parties' ? 'context_parties' : 'context_issues')->selectRaw('COUNT(*) AS total');
        foreach (array_values($types) as $index => $type) {
            [$condition, $bindings] = $this->listFilter($kind, 'type', (string) $type);
            $query->selectRaw("COUNT(CASE WHEN $condition THEN 1 END) AS type_$index", $bindings);
        }
        $result = $query->first();
        $counts = ['' => (int) $result->total];
        foreach (array_values($types) as $index => $type) {
            $counts[$type] = (int) $result->{'type_'.$index};
        }

        return $counts;
    }

    public function typeOptionValue(string $kind, string $type): string
    {
        $lower = strtolower($type);

        return $kind === 'parties' && isset(self::PARTY_TYPES[$lower]) ? $lower : $type;
    }

    private function parameter(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) ? trim($value) : '';
    }

    public function options(string $kind): array
    {
        $table = ['issues' => 'context_issues', 'parties' => 'context_parties', 'changes' => 'context_crs'][$kind];
        $columns = [
            'issues' => ['type' => 'Type', 'purpose' => 'Purpose', 'bias' => 'Bias', 'accountability' => 'Accountability', 'status' => 'Status'],
            'parties' => ['type' => 'Type', 'status' => 'Status'],
            'changes' => ['category' => 'Change category', 'department' => 'Department', 'priority' => 'Priority', 'status' => 'Status', 'action_status' => 'Action progress'],
        ][$kind];
        $labels = $kind === 'changes' ? [
            'category' => Changecategory::pluck('category', 'id'),
            'department' => Departments::pluck('departmentname', 'id'),
            'priority' => DB::table('priorities')->pluck('name', 'id'),
        ] : [];
        if ($kind === 'parties') {
            $labels['type'] = self::PARTY_TYPES;
        }
        $options = [];
        foreach ($columns as $column => $label) {
            $values = DB::table($table)->distinct()->pluck($column)->flatMap(function ($value) use ($column) {
                return in_array($column, ['type', 'category', 'purpose'], true) ? explode(',', (string) $value) : [$value];
            })->map(function ($value) use ($kind, $column) {
                $value = trim((string) $value);

                return $column === 'type' ? $this->typeOptionValue($kind, $value) : $value;
            })->unique()->mapWithKeys(function ($value) use ($labels, $column) {
                return [$value === '' ? '__empty' : $value => $value === '' ? 'Unspecified' : ($labels[$column][$value] ?? $value)];
            });
            if ($kind === 'parties' && $column === 'type') {
                $values = $values->union(self::PARTY_TYPES);
            }
            $options[$column] = [$label, $values->sort(SORT_NATURAL | SORT_FLAG_CASE)];
        }

        if ($kind === 'issues' && Schema::hasColumn('context_issues', 'significance')) {
            $options['significance'] = ['Significance', ContextFields::SIGNIFICANCE + ['__empty' => 'Unspecified']];
        }
        if ($kind === 'parties') {
            $options['requirements'] = ['Requirements', ['recorded' => 'Requirements recorded', 'missing' => 'No requirement text']];
            $accounts = DB::table('context_partiesreqs')->whereIn('Cid', DB::table('context_parties')->select('Cid'))
                ->distinct()->pluck('accountability')->map(fn ($value) => trim((string) $value))->unique()
                ->mapWithKeys(fn ($value) => [$value === '' ? '__empty' : $value => $value === '' ? 'Unspecified' : $value])
                ->sort(SORT_NATURAL | SORT_FLAG_CASE);
            $options['accountability'] = ['Accountability', $accounts];
            if (Schema::hasColumn('context_partiesreqs', 'applicability')) {
                $options['applicability'] = ['Applicability', ['Applicable' => 'Applicable', 'Not applicable' => 'Not applicable', 'To assess' => 'To assess', '__empty' => 'Unspecified']];
            }
        }
        if ($kind !== 'changes' && Schema::hasColumn($kind === 'issues' ? 'context_issues' : 'context_partiesreqs', 'next_review_on')) {
            $options['review'] = ['Review schedule', ContextReview::WINDOWS];
        }

        return $options;
    }

    public function registerReference(string $kind, $record): string
    {
        $id = $kind === 'parties' ? $record->Cid : $record->id;

        return self::REGISTER_PREFIXES[$kind].str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public function reference(string $kind, $record): string
    {
        if ($kind === 'changes') {
            return $record->crid ?: (string) $record->id;
        }
        if ($kind === 'parties') {
            return $record->partyid ?: (string) $record->Cid;
        }

        return $this->registerReference('issues', $record);
    }

    public function title(string $kind, $record): string
    {
        return ($kind === 'parties' ? $record->intr_party : $record->title) ?: 'Untitled';
    }

    public function category($value, $categories): string
    {
        return collect(explode(',', (string) $value))->map(function ($category) use ($categories) {
            $category = trim($category);
            return $categories[$category] ?? $category;
        })->filter()->implode(', ');
    }

    public function date($value): string
    {
        if (!$value) {
            return '—';
        }

        try {
            return Carbon::parse($value)->format('d M Y');
        } catch (\Exception $exception) {
            return (string) $value;
        }
    }

    public function categoryBreakdown()
    {
        $counts = [];
        $groups = DB::table('context_crs')->selectRaw('category, COUNT(*) as total')->groupBy('category')->get();
        foreach ($groups as $group) {
            $keys = array_unique(array_map(function ($value) {
                return str_replace(' ', '', trim($value));
            }, explode(',', (string) $group->category)));
            if (trim((string) $group->category) !== '') {
                $keys = array_diff($keys, ['']);
            }
            foreach ($keys as $key) {
                $counts[$key] = ($counts[$key] ?? 0) + $group->total;
            }
        }
        arsort($counts);

        return collect($counts)->map(function ($total, $value) {
            return (object) ['value' => (string) $value, 'total' => $total];
        })->values();
    }

    public function breakdown(string $column)
    {
        return DB::table('context_crs')
            ->selectRaw("COALESCE(TRIM($column), '') as value, COUNT(*) as total")
            ->groupByRaw("COALESCE(TRIM($column), '')")
            ->orderByDesc('total')->orderBy('value')->get();
    }
}
