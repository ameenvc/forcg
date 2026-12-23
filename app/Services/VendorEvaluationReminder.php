<?php

namespace App\Services;

use App\EmailNotification;
use App\Http\Controllers\VendorCycleController;
use App\User;
use App\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VendorEvaluationReminder
{
    public const ITEM = 'Request evaluation vendor';

    public static function roleLinks(int $cycleId, array $roles): array
    {
        $links = [];
        foreach ($roles as $role) {
            $links[VendorCycleController::ROLES[$role][1]] = route('vendor.cycle.show', [$cycleId, $role]);
        }
        return $links;
    }

    public function tracked(): bool
    {
        return Schema::hasTable('vendor_evaluation_cycles') && Schema::hasTable('vendor_cycle_submissions');
    }

    public function pendingLegacy()
    {
        return Vendor::where('is_deleted', false)->whereNotNull('evaluation_requested_time')
            ->where(function ($query) {
                $query->whereNull('evaluated_at')->orWhereColumn('evaluated_at', '<', 'evaluation_requested_time');
            })->whereDoesntHave('histories', function ($history) {
                $history->where('is_deleted', false)->where(function ($completed) {
                    $completed->whereColumn('approved_at', '>=', 'vendor.evaluation_requested_time')
                        ->orWhereColumn('evaluation_date', '>=', 'vendor.evaluation_requested_time');
                });
            })->when($this->tracked(), function ($query) {
                $query->whereNotExists(function ($cycles) {
                    $cycles->selectRaw('1')->from('vendor_evaluation_cycles')->whereColumn('vendor_id', 'vendor.id');
                });
            });
    }

    public function activeCycles()
    {
        return DB::table('vendor_evaluation_cycles as cycle')->join('vendor', 'vendor.id', '=', 'cycle.vendor_id')
            ->where('vendor.is_deleted', false)->whereNull('cycle.superseded_at')
            ->when(Schema::hasTable('vendor_cycle_decisions'), function ($query) {
                $query->whereNotExists(function ($decisions) {
                    $decisions->selectRaw('1')->from('vendor_cycle_decisions')->whereColumn('cycle_id', 'cycle.id');
                });
            })->select('cycle.*', 'vendor.vendor_name');
    }

    public function pendingRoles($assignment, array $submitted = []): array
    {
        $roles = [];
        foreach (VendorCycleController::ROLES as $role => [$field]) {
            $userId = (int) $assignment->$field;
            if ($userId && !in_array($role, $submitted, true)) $roles[$userId][] = $role;
        }
        return $roles;
    }

    public function eligible($delivery): bool
    {
        if (!EmailNotification::where('module', 'vendormanagement')->where('item', self::ITEM)->where('is_blocked', false)->exists()) {
            return false;
        }

        if ($delivery->kind === 'cycle-evaluation' && $this->tracked()) {
            $assignment = $this->activeCycles()->where('cycle.id', $delivery->record_id)->first();
            if (!$assignment) return false;
            $submitted = DB::table('vendor_cycle_submissions')->where('cycle_id', $assignment->id)->pluck('role')->all();
        } elseif (strpos($delivery->kind, 'legacy-evaluation:') === 0) {
            $assignment = $this->pendingLegacy()->whereKey($delivery->record_id)->first();
            if (!$assignment || $delivery->kind !== $this->legacyKind($assignment)) return false;
            $submitted = [];
        } else {
            return false;
        }

        return User::whereIn('id', array_keys($this->pendingRoles($assignment, $submitted)))
            ->where('approved', true)->where('is_email_verified', true)
            ->whereRaw('LOWER(email) = ?', [strtolower($delivery->recipient)])->exists();
    }

    public function legacyKind(Vendor $vendor): string
    {
        return 'legacy-evaluation:'.sha1((string) $vendor->evaluation_requested_time);
    }
}
