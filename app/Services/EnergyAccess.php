<?php

namespace App\Services;

use Illuminate\Support\Facades\{Auth, DB, Schema};
class EnergyAccess
{
    public function enabled() : void
    {
        abort_unless(Schema::hasTable('modenadisable') && Schema::hasColumn('modenadisable', 'energyperformance') && (int) (DB::table('modenadisable')->value('energyperformance') ?? 0) === 1, 403, 'Energy Management is not enabled for this organization.');
        abort_unless(Schema::hasTable('energy_enpis'), 503, 'Energy Management requires its database migration.');
    }
    public function admin() : bool
    {
        return Auth::guard('admin')->check();
    }
    public function id() : int
    {
        return (int) ($this->admin() ? Auth::guard('admin')->id() : Auth::id());
    }
    public function has(string $gate) : bool
    {
        if ($this->admin()) {
            return true;
        }
        if (!Auth::user() instanceof \App\User) {
            return false;
        }
        $permissions = app(RequestPermissions::class);
        $user = $permissions->userFor(Auth::user());
        return $user && $user->approved && $user->is_email_verified && ($permissions->allows(Auth::user(), 'enable-all') || $permissions->allows(Auth::user(), $gate));
    }
    public function browse() : void
    {
        $this->enabled();
        abort_unless($this->has('energy-all-pages'), 403);
    }
    public function scope($query, string $prefix = '')
    {
        if (!$this->has('energy-organization')) {
            $query->where(function ($q) use($prefix) {
                $q->where($prefix . 'owner_id', $this->id())->orWhere($prefix . 'reviewer_id', $this->id())->orWhere($prefix . 'approver_id', $this->id());
            });
        }
        return $query;
    }
    public function enpi($id)
    {
        $this->browse();
        $row = $this->scope(DB::table('energy_enpis'))->where('id', $id)->first();
        abort_unless($row, 404);
        return $row;
    }
    public function canEdit($enpi) : bool
    {
        return $this->has('energy-edit') && ($this->has('energy-organization') || (int) $enpi->owner_id === $this->id());
    }
}
