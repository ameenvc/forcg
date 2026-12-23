<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MeasureRequestPerformance
{
    const ATTRIBUTE = 'request_performance_metrics';

    public function handle($request, Closure $next)
    {
        if (!config('performance.enabled')) return $next($request);
        $metrics = (object) ['id' => (string) Str::uuid(), 'started' => microtime(true),
            'queries' => 0, 'sql_ms' => 0.0, 'max_query_ms' => 0.0, 'slow_queries' => [], 'logged' => false];
        $request->attributes->set(self::ATTRIBUTE, $metrics);
        try {
            $response = $next($request);
            $response->headers->set('X-Request-ID', $metrics->id);
            return $response;
        } finally {
            $metrics->application_ms = round((microtime(true) - $metrics->started) * 1000, 2);
            $metrics->application_queries = $metrics->queries;
            $metrics->application_sql_ms = $metrics->sql_ms;
        }
    }

    public function terminate($request, $response)
    {
        $metrics = $request->attributes->get(self::ATTRIBUTE);
        if (!$metrics) return;
        // Append after route termination callbacks so post-response reminder work
        // is visible as worker time, rather than mistaken for a fast request.
        app()->terminating(function () use ($request, $response, $metrics) {
            if ($metrics->logged) return;
            $metrics->logged = true;
            $workerMs = round((microtime(true) - $metrics->started) * 1000, 2);
            $rate = max(0, min(1, (float) config('performance.sample_rate', 0.01)));
            if ($workerMs < (int) config('performance.slow_request_ms', 1000)
                && $response->getStatusCode() < 500 && mt_rand() / mt_getrandmax() >= $rate) return;
            $route = $request->route();
            $bytes = ($response instanceof StreamedResponse || $response instanceof BinaryFileResponse)
                ? null : strlen((string) $response->getContent());
            try {
                Log::channel(config('performance.log_channel', 'performance'))->info('Request performance', [
                    'request_id' => $metrics->id, 'route' => $route ? $route->getName() : null,
                    'route_template' => $route ? $route->uri() : '[unmatched]', 'method' => $request->method(),
                    'status' => $response->getStatusCode(), 'application_ms' => $metrics->application_ms ?? null,
                    'worker_ms' => $workerMs, 'application_queries' => $metrics->application_queries ?? 0,
                    'application_sql_ms' => round($metrics->application_sql_ms ?? 0, 2),
                    'total_queries' => $metrics->queries, 'total_sql_ms' => round($metrics->sql_ms, 2),
                    'max_query_ms' => round($metrics->max_query_ms, 2), 'slow_queries' => $metrics->slow_queries,
                    'response_bytes' => $bytes, 'peak_allocated_bytes' => memory_get_peak_usage(true),
                ]);
            } catch (\Throwable $error) {
                // Optional diagnostics must not change an already completed response.
            }
        });
    }
}
