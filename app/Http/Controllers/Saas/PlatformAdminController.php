<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\SuperAdmin;
use App\Tenancy\PlatformAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformAdminController extends Controller
{
    public function index()
    {
        $admins = SuperAdmin::orderBy('id')->paginate(25);
        $roles = array_keys(PlatformAccess::roles());
        $counts = ['total' => \App\Tenancy\Tenant::count()];
        return view('saas.administrators', compact('admins', 'roles', 'counts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:190|unique:saas_central.super_admins,email',
            'role' => ['required', Rule::in(array_keys(PlatformAccess::roles()))], 'password' => 'required|string|min:12|max:128|confirmed']);
        DB::connection(config('tenancy.central_connection'))->transaction(function () use ($data) {
            $admin = new SuperAdmin(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
            $admin->forceFill(['platform_role' => $data['role']])->save();
            PlatformAccess::audit('administrator_created', $admin->id, ['role' => $data['role']]);
        });
        return back()->with('status', 'Administrator created. MFA enrollment is required at sign-in.');
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(PlatformAccess::roles()))], 'enabled' => 'required|boolean']);
        DB::connection(config('tenancy.central_connection'))->transaction(function () use ($data, $id) {
            // Serialize administrator changes to prevent concurrent removal of the last owner.
            $admins = SuperAdmin::orderBy('id')->lockForUpdate()->get();
            $admin = $admins->firstWhere('id', (int) $id);
            abort_unless($admin, 404);
            if ($admin->id === auth('superadmin')->id() && ($data['role'] !== 'owner' || !$data['enabled'])) {
                throw ValidationException::withMessages(['role' => 'Ask another owner to change your own role or disable your account.']);
            }
            $owners = $admins->filter(function ($a) { return $a->platform_enabled && $a->platform_role === 'owner'; })->count();
            if ($admin->platform_enabled && $admin->platform_role === 'owner' && $owners <= 1 && ($data['role'] !== 'owner' || !$data['enabled'])) {
                throw ValidationException::withMessages(['role' => 'At least one enabled owner is required.']);
            }
            $before = ['role' => $admin->platform_role, 'enabled' => $admin->platform_enabled];
            $admin->forceFill(['platform_role' => $data['role'], 'platform_enabled' => (bool) $data['enabled'], 'security_version' => $admin->security_version + 1])->save();
            PlatformAccess::audit('administrator_changed', $admin->id, ['before' => $before, 'after' => ['role' => $data['role'], 'enabled' => (bool) $data['enabled']]]);
        });
        return back()->with('status', 'Administrator updated. Existing sessions must sign in again.');
    }

    public function events()
    {
        $events = DB::connection(config('tenancy.central_connection'))->table('saas_security_events')->orderByDesc('id')->paginate(50);
        $counts = ['total' => \App\Tenancy\Tenant::count()];
        return view('saas.security-events', compact('events', 'counts'));
    }
}
