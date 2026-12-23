<?php

return [
    // Reuse the configured provider; objective-specific values may override it.
    'enabled' => env('OBJECTIVE_AI_ENABLED', env('RISK_AI_ENABLED', false)),
    'mode' => env('OBJECTIVE_AI_MODE', env('RISK_AI_MODE', 'demo')),
    'key' => env('OBJECTIVE_AI_API_KEY', env('RISK_AI_API_KEY')),
    'model' => env('OBJECTIVE_AI_MODEL', env('RISK_AI_MODEL', 'gpt-4.1-mini')),
];
