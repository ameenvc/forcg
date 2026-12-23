<?php

return [
    'issues' => [
        'title' => 'Supplier lead times have increased',
        'type' => 'External',
        'bias' => 'Negative',
        'significance' => 'High',
        'purpose' => 'Quality',
        'issue' => 'Lead times for critical supplies increased from two to four weeks, putting customer delivery commitments at risk.',
        'monitoring' => 'Review supplier lead times and on-time delivery monthly. Escalate exceptions to the operations meeting.',
        'accountability' => 'Procurement Manager',
    ],
    'parties' => [
        'intr_party' => 'Customers',
        'type' => 'External',
        'purpose' => 'Understand customer expectations for prompt complaint handling and consistent service.',
        'reqip' => 'Acknowledge customer complaints within one business day.',
        'monitoring' => 'Review the complaint log monthly and track the percentage acknowledged within one business day.',
        'accountability' => 'Customer Service Manager',
        'source_reference' => 'Customer service agreement, complaint handling section',
        'applicability' => 'Applicable',
        'applicability_reason' => 'The agreed response time applies to complaints about the services provided.',
    ],
];
