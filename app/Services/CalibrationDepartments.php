<?php

namespace App\Services;

use App\Calibration_instrument;
use App\Departments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CalibrationDepartments
{
    private $history;

    public function label(Calibration_instrument $instrument): ?string
    {
        $department = trim((string) $instrument->Department);
        if (!ctype_digit($department)) return $department !== '' ? $department : null;

        $activeName = optional($instrument->departmentdetails)->departmentname;
        if ($activeName) return $activeName;

        if ($this->history === null) {
            $this->history = Schema::hasTable('calibration_department_history')
                ? DB::table('calibration_department_history')->pluck('department_name', 'department_id')
                : collect();
        }
        return $this->history->get((int) $department) ?? 'Department unavailable';
    }

    public function rememberDeleted(int $id): void
    {
        if (!Schema::hasTable('calibration_department_history')) return;
        $department = Departments::whereKey($id)->lockForUpdate()->first();
        if (!$department) return;

        DB::table('calibration_department_history')->updateOrInsert(['department_id' => $id], [
            'department_name' => $department->departmentname,
            'department_code' => $department->code,
        ]);
        $this->history = null;
    }

    public function restoreLinks(int $newId, ?string $code): void
    {
        if (trim((string) $code) === '' || !Schema::hasTable('calibration_department_history')) return;
        if (Departments::where('code', $code)->where('id', '!=', $newId)->exists()) return;

        $history = DB::table('calibration_department_history')->where('department_code', $code);
        $oldIds = $history->pluck('department_id');
        if ($oldIds->count() !== 1 || Departments::whereKey($oldIds->first())->exists()) return;

        DB::table('calibration_instruments')->where('Department', (string) $oldIds->first())->update(['Department' => $newId]);
        $history->delete();
        $this->history = null;
    }
}
