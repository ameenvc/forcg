<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContextIssueLinks
{
    private const SOURCES = [
        'risk_ids' => [
            'table' => 'risks', 'id' => 'Rid', 'reference' => 'grp_id', 'title' => 'riskname',
            'pivot' => 'context_issue_risks', 'key' => 'risk_id', 'count' => 'risk_count',
            'module' => 'riskmanagement', 'permission' => 'risk-all-pages', 'label' => 'Risk', 'route' => 'risk.detail',
        ],
        'opportunity_ids' => [
            'table' => 'opportunity', 'id' => 'id', 'reference' => 'dep_id', 'title' => 'oppname',
            'pivot' => 'context_issue_opportunities', 'key' => 'opportunity_id', 'count' => 'opportunity_count',
            'module' => 'opportunity', 'permission' => 'opportunity-all-pages', 'label' => 'Opportunity', 'route' => 'opportunity.detail',
        ],
    ];

    public function available(): bool
    {
        $attributes = request()->attributes;
        $key = self::class.'.available';
        if (!$attributes->has($key)) {
            $attributes->set($key, collect(self::SOURCES)->contains(function ($source) {
                return $this->canBrowse($source);
            }));
        }

        return $attributes->get($key);
    }

    public function fields(ContextFields $fields): array
    {
        $attributes = request()->attributes;
        if ($attributes->has(self::class)) {
            return $attributes->get(self::class);
        }

        $definitions = [];
        foreach (self::SOURCES as $name => $source) {
            if (!$this->canBrowse($source)) {
                continue;
            }

            $options = $this->targets($source)->orderBy($source['title'])->orderBy($source['id'])
                ->get($this->displayColumns($source))->mapWithKeys(function ($record) {
                    return [$record->record_id => $this->displayName($record)];
                })->all();
            $label = $name === 'risk_ids' ? 'Link Risks' : 'Link Opportunities';
            $definitions[$name] = $fields->field($label, 'multi', 'nullable|array', $options);
        }

        $attributes->set(self::class, $definitions);

        return $definitions;
    }

    public function addCounts(Builder $query): Builder
    {
        foreach (self::SOURCES as $source) {
            $query->selectSub($this->linkedTargets($source)->selectRaw('COUNT(*)')
                ->whereColumn($source['pivot'].'.issue_id', 'context_issues.id'), $source['count']);
        }

        return $query;
    }

    public function selections(int $issueId): array
    {
        $values = [];
        foreach (self::SOURCES as $name => $source) {
            $values[$name] = $this->linkedTargets($source)->where($source['pivot'].'.issue_id', $issueId)
                ->orderBy($source['pivot'].'.'.$source['key'])->pluck($source['pivot'].'.'.$source['key'])->all();
        }

        return $values;
    }

    public function removeForIssues(array $issueIds): void
    {
        foreach (self::SOURCES as $source) {
            DB::table($source['pivot'])->whereIn('issue_id', $issueIds)->delete();
        }
    }

    public function sync(int $issueId, array $links, string $prefix = ''): void
    {
        foreach ($links as $name => $ids) {
            $source = self::SOURCES[$name];
            $ids = array_values(array_unique($ids));
            if ($ids && $this->targets($source)->whereIn($source['id'], $ids)->orderBy($source['id'])
                ->lockForUpdate()->pluck($source['id'])->count() !== count($ids)) {
                throw ValidationException::withMessages([$prefix.$name => 'A selected record is no longer available.']);
            }

            DB::table($source['pivot'])->where('issue_id', $issueId)->delete();
            if ($ids) {
                DB::table($source['pivot'])->insert(array_map(function ($id) use ($issueId, $source) {
                    return ['issue_id' => $issueId, $source['key'] => $id];
                }, $ids));
            }
        }
    }

    public function report(int $issueId): array
    {
        $fields = [];
        $links = [];
        foreach (self::SOURCES as $source) {
            if (!$this->canBrowse($source)) {
                continue;
            }

            $records = $this->linkedTargets($source)->where($source['pivot'].'.issue_id', $issueId)
                ->orderBy($source['title'])->get($this->displayColumns($source));
            foreach ($records as $record) {
                $label = $source['label'].' · '.($record->record_reference ?: $record->record_id);
                if (isset($fields[$label])) {
                    $label .= ' · '.$record->record_id;
                }
                $fields[$label] = $record->record_title ?: $this->displayName($record);
                $links[$label] = route($source['route'], $record->record_id);
            }
        }

        return [$fields, $links];
    }

    private function canBrowse(array $source): bool
    {
        $permissions = app(RequestPermissions::class);

        return (int) DB::table('modenadisable')->value($source['module']) === 1
            && (Auth::guard('admin')->check() || $permissions->allows(Auth::user(), $source['permission'])
                || $permissions->allows(Auth::user(), 'enable-all'));
    }

    private function targets(array $source): Builder
    {
        $query = DB::table($source['table']);

        return $source['table'] === 'risks' ? $query->whereNull('risks.deleted_at') : $query;
    }

    private function linkedTargets(array $source): Builder
    {
        return $this->targets($source)->join($source['pivot'], $source['pivot'].'.'.$source['key'], '=', $source['table'].'.'.$source['id']);
    }

    private function displayColumns(array $source): array
    {
        return [
            $source['table'].'.'.$source['id'].' as record_id',
            $source['reference'].' as record_reference',
            $source['title'].' as record_title',
        ];
    }

    private function displayName($record): string
    {
        $reference = $record->record_reference ?: (string) $record->record_id;

        return filled($record->record_title) ? $reference.' · '.$record->record_title : $reference;
    }
}
