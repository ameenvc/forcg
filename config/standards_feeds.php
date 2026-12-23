<?php

return [
    'iso' => ['label' => 'ISO', 'url' => env('STANDARDS_ISO_FEED_URL'), 'token' => env('STANDARDS_ISO_FEED_TOKEN'), 'publishers' => ['ISO', 'ISO/IEC'], 'domains' => ['iso.org']],
    'fsc' => ['label' => 'FSC', 'url' => env('STANDARDS_FSC_FEED_URL'), 'token' => env('STANDARDS_FSC_FEED_TOKEN'), 'publishers' => ['FSC'], 'domains' => ['fsc.org']],
    'api' => ['label' => 'American Petroleum Institute', 'url' => env('STANDARDS_API_FEED_URL'), 'token' => env('STANDARDS_API_FEED_TOKEN'), 'publishers' => ['API'], 'domains' => ['api.org']],
];
