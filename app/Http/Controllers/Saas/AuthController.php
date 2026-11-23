<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function form()
    {
        return view('saas.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (!Auth::guard('superadmin')->attempt($credentials, false)) {
            \App\Tenancy\PlatformAccess::audit('password_login_failed', null, ['email_hash' => hash('sha256', strtolower($credentials['email']))]);
            return back()->withErrors(['email' => 'The supplied credentials are invalid.'])->withInput($request->only('email'));
        }
        $admin = Auth::guard('superadmin')->user();
        if (!$admin->platform_enabled) {
            Auth::guard('superadmin')->logout();
            return back()->withErrors(['email' => 'The supplied credentials are invalid.']);
        }
        $request->session()->forget(['saas.mfa_id', 'saas.mfa_version', 'saas.mfa_at', 'saas.enrollment', 'saas.recovery_codes']);
        $request->session()->regenerate();
        $request->session()->put('saas.auth_version', $admin->security_version);
        \App\Tenancy\PlatformAccess::audit('password_login', $admin->id);
        if (config('tenancy.require_mfa')) { return redirect()->route('saas.mfa.form'); }
        return redirect()->route('saas.tenants.index');
    }

    public function logout(Request $request)
    {
        Auth::guard('superadmin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('saas.login');
    }
}
