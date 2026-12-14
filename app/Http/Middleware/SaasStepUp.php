<?php

namespace App\Http\Middleware;

use App\Tenancy\StepUpReplay;
use Closure;

class SaasStepUp
{
    public function handle($request, Closure $next)
    {
        if (config('tenancy.require_mfa') && $request->session()->get('saas.mfa_at', 0) < time() - max(60, (int) config('tenancy.stepup_seconds', 1800))) {
            $saved = StepUpReplay::remember($request, auth('superadmin')->user());
            return redirect()->route('saas.mfa.form')->with('status', $saved
                ? 'Enter your authenticator or recovery code. Your action will then continue automatically.'
                : 'Verify your authenticator or recovery code, then submit this action again.');
        }
        return $next($request);
    }
}
