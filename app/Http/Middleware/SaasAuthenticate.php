<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class SaasAuthenticate
{
    public function handle($request, Closure $next)
    {
        if (!Auth::guard('superadmin')->check()) {
            return redirect()->route('saas.login');
        }
        Auth::shouldUse('superadmin');
        $admin = Auth::guard('superadmin')->user();
        if ((config('tenancy.require_mfa') && !$request->session()->has('saas.auth_version')) || !$admin->platform_enabled || ($request->session()->has('saas.auth_version')
            && $request->session()->get('saas.auth_version') !== $admin->security_version)) {
            Auth::guard('superadmin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('saas.login');
        }
        if (config('tenancy.require_mfa') && !$request->routeIs('saas.mfa.*', 'saas.logout')
            && !\App\Tenancy\PlatformMfa::verified($request->session(), $admin)) {
            return redirect()->route('saas.mfa.form');
        }
        return $next($request);
    }
}
