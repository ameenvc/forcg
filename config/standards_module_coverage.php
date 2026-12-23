<?php

$quality = ['complaintmanagement', 'customer_satisfaction', 'vendormanagement', 'calibration'];
$environment = ['enviaspects', 'compliance', 'wastemanagement', 'emergencyresponse', 'energyperformance'];
$safety = ['ohsrisk', 'incidentreport', 'hse', 'nearmiss', 'emergencyresponse', 'occhealth'];
$security = ['compliance', 'hr', 'elearning'];
$supply = ['vendormanagement', 'compliance'];
$assets = ['maintainance', 'calibration', 'vendormanagement'];

return [
    'themes' => [
        'context' => ['contextmanagement', 'compliance'],
        'leadership' => ['documentmanagement', 'managementreview'],
        'planning' => ['riskmanagement', 'objectives'],
        'support' => ['documentmanagement', 'hr', 'elearning'],
        'operations' => ['documentmanagement'],
        'evaluation' => ['auditmanagement', 'managementreview', 'objectives'],
        'improvement' => ['correctiveaction'],
    ],
    'families' => [
        'ISO 9001' => $quality,
        'ISO 14001' => $environment,
        'ISO 45001' => $safety,
        'ISO/IEC 27001' => $security,
        'ISO 22000' => $supply,
        'ISO 50001' => ['energyperformance', 'calibration', 'maintainance'],
        'ISO 22301' => ['emergencyresponse', 'vendormanagement'],
        'ISO 13485' => array_merge($quality, ['compliance']),
        'ISO 14298' => array_merge($security, ['vendormanagement']),
        'ISO 15378' => array_merge($quality, ['compliance']),
        'ISO/IEC 20000-1' => ['complaintmanagement', 'customer_satisfaction', 'vendormanagement'],
        'ISO 20121' => ['enviaspects', 'wastemanagement', 'vendormanagement'],
        'ISO 21001' => ['elearning', 'hr', 'customer_satisfaction', 'complaintmanagement'],
        'ISO 21101' => $safety,
        'ISO 21401' => array_merge($environment, ['vendormanagement']),
        'ISO 22163' => array_merge($quality, ['maintainance']),
        'ISO 28000' => array_merge($security, ['vendormanagement', 'emergencyresponse']),
        'ISO/IEC 27701' => $security,
        'ISO 29001' => array_merge($quality, $assets),
        'ISO 30301' => ['documentmanagement', 'compliance'],
        'ISO 34101-1' => array_merge($supply, ['enviaspects']),
        'ISO 35001' => ['ohsrisk', 'compliance', 'elearning'],
        'ISO 37001' => ['compliance', 'vendormanagement', 'elearning'],
        'ISO 37101' => ['enviaspects', 'energyperformance', 'wastemanagement'],
        'ISO 37301' => ['compliance', 'elearning'],
        'ISO/IEC 42001' => ['compliance', 'elearning', 'vendormanagement'],
        'ISO 44001' => ['vendormanagement', 'objectives'],
        'ISO 46001' => ['enviaspects', 'calibration', 'maintainance'],
        'ISO 55001' => $assets,
        'ISO 56001' => ['opportunity', 'objectives', 'managementreview'],
        'API SPEC Q1' => array_merge($quality, $assets),
        'API SPEC Q2' => array_merge($quality, $assets, ['emergencyresponse']),
        'FSC-STD-40-004' => $supply,
        'FSC-STD-01-001' => array_merge($environment, ['vendormanagement', 'ohsrisk']),
    ],
];
