<?php
return [
    'lean_register_assets' => (bool) env('LEAN_REGISTER_ASSETS', true),
    'enabled' => (bool) env('PERFORMANCE_ENABLED', true),
    'sample_rate' => (float) env('PERFORMANCE_SAMPLE_RATE', 0.01),
    'slow_request_ms' => (int) env('PERFORMANCE_SLOW_REQUEST_MS', 1000),
    'slow_query_ms' => (int) env('PERFORMANCE_SLOW_QUERY_MS', 250),
    'sql_diagnostics' => (bool) env('PERFORMANCE_SQL_DIAGNOSTICS', false),
    'log_channel' => 'performance',
];
