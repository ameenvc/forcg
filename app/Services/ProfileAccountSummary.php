<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

/** Only display fields for the signed-in account; never pass authentication secrets to views. */
class ProfileAccountSummary
{
    public function forAccount($actor, bool $admin, $mfa = null): array
    {
        $directory = null;
        if (Schema::hasTable('users')) {
            $query = DB::table('users')->where('email', $actor->email);
            if (Schema::hasColumn('users', 'deleted_at')) $query->whereNull('deleted_at');
            $directory = $query->first();
        }
        $employeeId = $directory->employeeid ?? $actor->employeeid ?? null;
        $employee = null;
        if ($employeeId && Schema::hasTable('employee_details')) {
            $query = DB::table('employee_details')->where('emp_number', $employeeId);
            if (Schema::hasColumn('employee_details', 'is_deleted')) $query->where(function ($q) { $q->where('is_deleted', 0)->orWhereNull('is_deleted'); });
            $employee = $query->first();
        }
        $department = $directory->deptid ?? $actor->deptid ?? null;
        if ($employee && $this->recorded($employee->emp_department ?? null)) {
            $reference = $employee->emp_department;
            if (Schema::hasTable('departments')) {
                $name = ctype_digit((string)$reference)
                    ? DB::table('departments')->where('id', $reference)->value('departmentname')
                    : DB::table('departments')->where('departmentname', $reference)->value('departmentname');
                $department = $name ?: $department;
            }
        }
        $picture = $directory->profile_picture ?? $actor->profile_picture ?? null;
        $hasAvatar = $picture && basename($picture) === $picture && is_file(public_path('storage/profile/'.$picture));
        $configured = !empty($actor->google2fa_secret);
        $enforced = !empty($mfa->meta_value);
        return [
            'learning' => $this->learning($employeeId),
            'name' => $actor->name,
            'email' => $actor->email,
            'employee_id' => $this->value($employeeId),
            'department' => $this->value($department),
            'position' => $this->value($employee->emp_position ?? null),
            'joining_date' => $this->date($employee->joining_date ?? null),
            'account_created' => $this->date($actor->created_at ?? null),
            'role' => $admin ? 'Administrator' : 'User',
            'email_verified' => !empty($actor->email_verified_at) || in_array(strtolower((string)($actor->is_email_verified ?? '')), ['1','true','yes'], true),
            'avatar_url' => $hasAvatar ? asset('storage/profile/'.$picture) : asset('media/avatars/avatar10.jpg'),
            'has_avatar' => (bool)$hasAvatar,
            'can_update_avatar' => $directory !== null,
            'mfa_available' => $mfa !== null,
            'mfa_enforced' => $enforced,
            'mfa_enabled' => $enforced || !empty($actor->enable_2fa),
            'authenticator_configured' => $configured,
        ];
    }

    private function learning($employeeId): array
    {
        if (!$this->recorded($employeeId) || !Schema::hasTable('hr_training') || !Schema::hasColumn('hr_training', 'emp_number')) return [];
        // Legacy training records store participant numbers as comma-separated lists.
        $token = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string)$employeeId);
        return DB::table('hr_training')->where(function ($q) use ($employeeId, $token) {
            $q->where('emp_number', (string)$employeeId);
            foreach ([$token.',%', '%,'.$token, '%,'.$token.',%'] as $pattern) {
                $q->orWhereRaw("emp_number LIKE ? ESCAPE '!'", [$pattern]);
            }
        })->orderByDesc('id')->limit(3)->get()->map(function ($row) {
            return ['title'=>$this->value($row->training_title ?? null),
                'type'=>$this->value($row->training_type ?? null),
                'period'=>$this->value($row->periods ?? null)];
        })->all();
    }

    private function recorded($value): bool { return $value !== null && !in_array(trim((string)$value), ['', '-', '0'], true); }
    private function value($value): string { return $this->recorded($value) ? (string)$value : 'Not recorded'; }
    private function date($value): string
    {
        if ($value instanceof \DateTimeInterface) return $value->format('d M Y');
        if (!$this->recorded($value)) return 'Not recorded';
        foreach (['Y-m-d H:i:s','Y-m-d','d-m-Y','d/m/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, (string)$value);
                if ($date && $date->format($format) === (string)$value) return $date->format('d M Y');
            } catch (\Throwable $e) { /* Unknown legacy dates remain explicitly unavailable. */ }
        }
        return 'Not recorded';
    }
}
