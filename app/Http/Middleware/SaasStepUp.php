<?php

namespace App\Http\Middleware;

use Closure;

class SaasStepUp
{
    public function handle($request, Closure $next)
    {
        if (config('tenancy.require_mfa') && $request->session()->get('saas.mfa_at', 0) < time() - 300) {
            return redirect()->route('saas.mfa.form')->with('status', 'Verify your authenticator or recovery code, then submit this action again.');
        }
        return $next($request);
    }
}
