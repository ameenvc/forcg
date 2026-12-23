<?php

namespace App\Services\MyBoard;

use Illuminate\Support\Facades\Schema;

class AchievementEvidenceScope
{
    public static function apply($query, array $source): bool
    {
        if (!isset($source['evidence_parent'])) return true;

        [$table, $key] = $source['evidence_parent'];
        if (!Schema::hasTable($table) || !Schema::hasColumn($source['table'], $source['parent_id'])) return false;

        $columns = Schema::getColumnListing($table);
        if (array_diff(array_merge([$key], array_keys($source['parent_condition_not'] ?? [])), $columns)) return false;

        $query->whereExists(function ($parent) use ($table, $key, $source, $columns) {
            $parent->selectRaw('1')->from($table)->whereColumn($table.'.'.$key, $source['table'].'.'.$source['parent_id']);
            foreach ($source['parent_condition_not'] ?? [] as $field => $value) {
                $parent->where($table.'.'.$field, '<>', $value);
            }
            foreach (['deleted_at', 'archived_at'] as $field) {
                if (in_array($field, $columns, true)) $parent->whereNull($table.'.'.$field);
            }
            if (in_array('is_deleted', $columns, true)) {
                $parent->where(fn ($active) => $active->whereNull($table.'.is_deleted')->orWhere($table.'.is_deleted', false));
            }
        });

        return true;
    }
}
