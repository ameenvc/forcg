<?php

namespace App\Http\Middleware;

use Closure;

class SaasPermission
{
    public function handle($request, Closure $next, $permission)
    {
        abort_unless(auth('superadmin')->user()->canPlatform($permission), 403);
        return $next($request);
    }
}
