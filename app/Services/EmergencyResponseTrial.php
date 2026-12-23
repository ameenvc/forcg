<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class EmergencyResponseTrial
{
    public const LIMIT = 5;
    public const SETTINGS = 'emergency_response_trial_settings';
    public const RECORDS = 'emergency_response_trial_records';

    public function ready(): bool
    {
        return Schema::hasTable(self::SETTINGS) && Schema::hasTable(self::RECORDS);
    }

    public function mode(): string
    {
        if ((int) DB::table('modenadisable')->value('emergencyresponse') === 1) {
            return 'full';
        }

        return $this->ready() ? (DB::table(self::SETTINGS)->where('id', 1)->value('mode') ?? 'off') : 'off';
    }

    public function canUse(): bool
    {
        $permissions = app(RequestPermissions::class);
        $actor = Auth::user();

        return Auth::guard('admin')->check() || ($actor
            && ($permissions->allows($actor, 'emergency-all-pages') || $permissions->allows($actor, 'enable-all')));
    }

    public function remaining(): int
    {
        return max(0, self::LIMIT - DB::table(self::RECORDS)->count());
    }

    public function requestAccess(int $userId): bool
    {
        return DB::transaction(function () use ($userId) {
            $company = DB::table('modenadisable')->lockForUpdate()->first();
            $settings = DB::table(self::SETTINGS)->where('id', 1)->lockForUpdate()->first();
            abort_unless($company && !(int) $company->emergencyresponse && $settings
                && in_array($settings->mode, ['preview', 'trial'], true), 403);

            return DB::table(self::SETTINGS)->where('id', 1)->whereNull('requested_at')->update([
                'requested_by'=>$userId, 'requested_at'=>now(),
            ]) === 1;
        });
    }

    public function create(callable $write)
    {
        return DB::transaction(function () use ($write) {
            $company = DB::table('modenadisable')->lockForUpdate()->first();
            if ((int) ($company->emergencyresponse ?? 0) === 1) {
                return $write(false);
            }

            abort_unless($this->ready() && $this->canUse(), 403);
            $settings = DB::table(self::SETTINGS)->where('id', 1)->lockForUpdate()->first();
            abort_unless(($settings->mode ?? null) === 'trial', 403);

            return $write(true);
        });
    }

    public function reserve(bool $trial): void
    {
        if ($trial && $this->remaining() === 0) {
            throw ValidationException::withMessages(['trial_limit'=>'The five trial records have been used. Request full access to add more.']);
        }
    }

    public function record(int $id): void
    {
        DB::table(self::RECORDS)->insert(['record_id'=>$id]);
    }
}
