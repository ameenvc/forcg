<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DepartmentDirectory
{
    public function maintained()
    {
        return DB::table('departments')->whereNull('removed_at');
    }

    public function forAssignment($existingId = null)
    {
        return DB::table('departments')->where(function ($query) use ($existingId) {
            $query->where('is_active', 1);
            if ($existingId) $query->orWhere('id', $existingId);
        });
    }

    public function assignmentRule($existingId = null)
    {
        // The existing value may be retained. A new assignment must be active.
        return Rule::exists('departments', 'id')->where(function ($query) use ($existingId) {
            $query->where(function ($eligible) use ($existingId) {
                $eligible->where('is_active', 1);
                if ($existingId) $eligible->orWhere('id', $existingId);
            });
        });
    }

    public function retire(int $id): void
    {
        $this->maintained()->where('id', $id)->update([
            'is_active' => false, 'removed_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function retiredIdentity(?string $name, ?string $code)
    {
        return DB::table('departments')->whereNotNull('removed_at')
            ->where('departmentname', $name)->where('code', $code)->first();
    }

    public function inactiveChoices()
    {
        if (!Schema::hasColumn('departments', 'is_active')) return collect();
        return DB::table('departments')->where('is_active', false)->orWhereNull('is_active')->get(['id', 'departmentname', 'code']);
    }
}
