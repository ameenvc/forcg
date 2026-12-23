<?php

namespace App\Http\Middleware;
use App\User;
use Closure;
use Auth;
use Cache;
use Carbon\Carbon;

class LastSeenUserActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (config('tenancy.enabled') && !app(\App\Tenancy\TenantContext::class)->tenant) {
            return $next($request);
        }

        if (Auth::check())
        {
            $expiresAt = Carbon::now()->addMinutes(1); // keep online for 1 min
            Cache::put('user-is-online-' . Auth::user()->email, true, $expiresAt);

            // Page fragments and AJAX draws share a one-minute heartbeat instead of
            // updating the same database row for every request. Online presence still
            // refreshes on every request, using the existing one-minute expiry.
            $heartbeat = 'user-last-seen-write-' . hash('sha256', Auth::user()->email);
            if (Cache::add($heartbeat, true, $expiresAt)) {
                try {
                    User::where('email', Auth::user()->email)->update(['last_seen' => Carbon::now()->format('Y-m-d H:i:s')]);
                } catch (\Throwable $error) {
                    Cache::forget($heartbeat);
                    throw $error;
                }
            }
        }
        return $next($request);
    }
}
