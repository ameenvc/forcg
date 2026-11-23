<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;

class SaasMfaThrottle extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $id = Auth::guard('superadmin')->id();
        return sha1('saas-mfa|' . ($id ? 'account:' . $id : 'ip:' . $request->ip()));
    }
}
