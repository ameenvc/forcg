<?php
return [
    'enabled' => env('COMPLIANCE_AI_ENABLED', env('RISK_AI_ENABLED', false)),
    'key' => env('COMPLIANCE_AI_API_KEY', env('RISK_AI_API_KEY')),
    'model' => env('COMPLIANCE_AI_MODEL', 'gpt-4.1-mini'),
];
