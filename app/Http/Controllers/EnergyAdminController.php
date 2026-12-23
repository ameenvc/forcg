<?php

namespace App\Http\Controllers;

use App\Services\{EnergyAccess, EnergyPerformance, RequestPermissions};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\Rule;
class EnergyAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:admin', 'mfa']);
    }
    public function index(Request $r)
    {
        $r->validate(['user_id' => 'nullable|integer|min:1']);
        $users = \App\User::orderBy('name')->get(['id', 'name', 'email']);
        $selected = $r->input('user_id');
        $grants = $selected ? DB::table('user_gates')->where('users_id', $selected)->pluck('key')->all() : [];
        $enabled = Schema::hasColumn('modenadisable', 'energyperformance') ? (int) DB::table('modenadisable')->value('energyperformance') : 0;
        return response()->view('admin.energy.access', compact('users', 'selected', 'grants', 'enabled') + ['energyAccess' => app(EnergyAccess::class), 'model' => DB::table('modenadisable')->first()])->header('Cache-Control', 'private, no-store');
    }
    public function save(Request $r)
    {
        abort_unless(Schema::hasTable('energy_events'), 503, 'Apply the Energy Management migration first.');
        $data = $r->validate(['user_id' => 'required|integer', 'grants' => 'nullable|array', 'grants.*' => ['string', Rule::in(array_keys(\App\Services\EnergyPermissions::all()))], 'reason' => 'required|string|max:2000']);
        $user = \App\User::find($data['user_id']);
        abort_unless($user, 422);
        $grants = array_values(array_unique($data['grants'] ?? []));
        if ($grants && !in_array('energy-all-pages', $grants, true)) {
            $grants[] = 'energy-all-pages';
        }
        $columns = Schema::getColumnListing('user_gates');
        $metadata = [];
        if (in_array('saver_users_id', $columns, true)) {
            $metadata['saver_users_id'] = app(RequestPermissions::class)->userFor(\Illuminate\Support\Facades\Auth::guard('admin')->user())->id ?? 0;
        }
        if (in_array('created_at', $columns, true)) {
            $metadata += ['created_at' => now(), 'updated_at' => now()];
        }
        DB::transaction(function () use($data, $grants, $metadata) {
            DB::table('users')->where('id', $data['user_id'])->lockForUpdate()->first();
            $old = DB::table('user_gates')->where('users_id', $data['user_id'])->whereIn('key', array_keys(\App\Services\EnergyPermissions::all()))->pluck('key')->all();
            DB::table('user_gates')->where('users_id', $data['user_id'])->whereIn('key', array_keys(\App\Services\EnergyPermissions::all()))->delete();
            $rows = [];
            foreach ($grants as $key) {
                $rows[] = ['users_id' => $data['user_id'], 'key' => $key] + $metadata;
            }
            if ($rows) {
                DB::table('user_gates')->insert($rows);
            }
            app(EnergyPerformance::class)->event(0, 'access', $data['user_id'], 'Permissions updated', ['before' => $old, 'after' => $grants, 'reason' => $data['reason']]);
        });
        app(RequestPermissions::class)->forget();
        $destination = $r->boolean('return_to_roles')
            ? redirect()->to(url('/admin/manageRoles') . '?' . http_build_query(['val' => $user->id, 'value' => $user->email, 'module' => 'energyperformance']))
            : redirect()->route('energy.admin', ['user_id' => $user->id]);
        return $destination->with('success', 'Energy permissions updated. Existing enable-all access still applies.');
    }
}
