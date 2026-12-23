<?php

return [
    'enabled' => env('VENDOR_AUTOMATION_ENABLED', false),
    'auto_start' => env('VENDOR_AUTOMATION_AUTO_START', false),
    'legal_entity' => env('VENDOR_AUTOMATION_LEGAL_ENTITY'),
    'owner_id' => env('VENDOR_AUTOMATION_OWNER_ID'),
    'defaults' => [
        'end_user_id' => env('VENDOR_AUTOMATION_END_USER_ID'),
        'system_compliance_user_id' => env('VENDOR_AUTOMATION_COMPLIANCE_ID'),
        'supply_chain_representative_user_id' => env('VENDOR_AUTOMATION_SUPPLY_CHAIN_ID'),
    ],
    'rubric' => env('VENDOR_AUTOMATION_RUBRIC', 'product'),
    'cycle_days' => 14,
    'feed_max_hours' => 36,
    'approval_days' => 5,
    'expiry_notice_days' => 30,
    'minimum_schedules' => 5,
    'minimum_inspected_quantity' => 20,
    'maximum_rejection_percent' => 5,
    'minimum_delivery_percent' => 85,
    'rejection_increase_points' => 3,
    'required_qualifications' => [
        'critical' => ['iso', 'insurance'],
        'semi_critical' => [],
        'non_critical' => [],
    ],
    'major_ncr_type_orders' => array_filter(explode(',', env('VENDOR_AUTOMATION_MAJOR_NCR_TYPES', ''))),
];
