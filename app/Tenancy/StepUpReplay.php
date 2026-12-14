<?php

namespace App\Tenancy;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Remembers a state-changing request that was interrupted by the MFA step-up, so it
 * can be re-submitted once after the admin confirms their code.
 *
 * Safety rules: the saved data lives only in the server-side session; the target is a
 * named route (never a URL taken from the request) that must itself require step-up;
 * it belongs to one admin; it expires quickly; and it can be taken exactly once.
 */
class StepUpReplay
{
    const KEY = 'saas.stepup_pending';
    const MAX_BYTES = 60000;

    /** Save the interrupted request. Returns false when it cannot be replayed safely. */
    public static function remember(Request $request, $admin)
    {
        $request->session()->forget(self::KEY);
        $route = $request->route();
        if (!$admin || !$route || !$route->getName() || !in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || $request->allFiles() || $request->isJson() || !self::requiresStepUp($route)) {
            return false;
        }
        $input = $request->except(['_token', '_method']);
        if (strlen(json_encode($input)) > self::MAX_BYTES) { return false; }
        $window = max(60, (int) config('tenancy.stepup_seconds', 1800));
        $request->session()->put(self::KEY, [
            'admin' => $admin->id, 'route' => $route->getName(), 'parameters' => array_map('strval', $route->parameters()),
            'method' => $request->method(), 'input' => $input, 'until' => time() + min($window, 600),
        ]);
        return true;
    }

    public static function has(Request $request, $admin)
    {
        $pending = $request->session()->get(self::KEY);
        return self::valid($pending, $admin);
    }

    /** Take the saved request out of the session (single use). Returns null if missing, expired, foreign or unsafe. */
    public static function take(Request $request, $admin)
    {
        $pending = $request->session()->pull(self::KEY);
        if (!self::valid($pending, $admin)) { return null; }
        return ['action' => route($pending['route'], $pending['parameters'], false), 'method' => $pending['method'],
            'route' => $pending['route'], 'fields' => self::flatten($pending['input'])];
    }

    private static function valid($pending, $admin)
    {
        if (!is_array($pending) || !$admin || ($pending['admin'] ?? null) !== $admin->id || ($pending['until'] ?? 0) < time()) { return false; }
        $route = Route::getRoutes()->getByName($pending['route'] ?? '');
        return $route && self::requiresStepUp($route) && in_array($pending['method'] ?? '', $route->methods(), true);
    }

    private static function requiresStepUp($route)
    {
        return in_array('saas.stepup', $route->gatherMiddleware(), true);
    }

    /** Turn nested input into [name, value] pairs for hidden form fields. */
    public static function flatten($value, $prefix = '')
    {
        $fields = [];
        foreach ((array) $value as $key => $item) {
            $name = $prefix === '' ? (string) $key : $prefix . '[' . $key . ']';
            if (is_array($item)) { $fields = array_merge($fields, self::flatten($item, $name)); }
            else { $fields[] = [$name, $item === null ? '' : (string) $item]; }
        }
        return $fields;
    }
}
