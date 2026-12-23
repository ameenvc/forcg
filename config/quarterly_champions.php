<?php

$acceptedReport = [
    'field' => 'postedby', 'identity' => 'employeeid', 'date' => 'created_at', 'kind' => 'report',
    'label' => 'Accepted safety report',
    'conditions_in' => ['processstage' => ['Approved', 'Awaiting actions', 'Actions Proposed', 'Action Approved', 'Actions Completed', 'Accomplished']],
];

return [
    'tag_categories' => [
        'safety' => ['safety', 'ohs', 'health & safety', 'occupational health and safety', 'health and safety'],
        'environment' => ['environment', 'environmental', 'environmental management'],
        'quality' => ['quality', 'quality management'],
    ],
    'sources' => [
        'hse_observations' => ['award_source' => 'observation', 'award_category' => 'safety', 'extra_events' => [$acceptedReport]],
        'near_misses' => ['award_source' => 'near-miss', 'award_category' => 'safety', 'extra_events' => [$acceptedReport]],
        'incidents' => ['award_source' => 'incident', 'award_category' => 'safety', 'extra_events' => [
            ['field' => 'adder_email', 'identity' => 'email', 'date' => 'created_at', 'kind' => 'report',
                'label' => 'Accepted incident report', 'conditions_in' => ['reviewed' => ['Reviewed', 'Approved', 'Closed']]],
        ]],
        'incident_entry_reviews' => ['award_source' => 'incident', 'award_category' => 'safety'],
        'complaints' => ['award_source' => 'complaint', 'award_category' => 'quality'],
        'risks' => ['award_source' => 'risk', 'award_tag' => 'riskgroup'],
        'mitigations' => ['award_source' => 'mitigation', 'award_tag' => 'mitigation-risk'],
        'opportunities' => ['award_source' => 'opportunity', 'award_tag' => 'opportunity'],

    ],
    'record_sources' => [
        ['module' => 'ohsrisk', 'table' => 'ohs', 'id' => 'id', 'title' => ['activity'], 'reference' => ['actid'],
            'award_source' => 'ohs-assessment', 'award_category' => 'safety',
            'path' => '/user/ohsrisk/assessments/{id}', 'score' => true, 'events' => [
                ['field' => 'postedby', 'identity' => 'employeeid', 'date' => 'created_at', 'kind' => 'report',
                    'label' => 'Accepted OHS assessment', 'conditions_in' => ['risk_status' => ['Reviewed', 'Approved']]],
            ]],
    ],
    'assessment_sources' => [
        'ohs-review' => [
            'module' => 'ohsrisk', 'award_source' => 'ohs-assessment', 'award_category' => 'safety',
            'evidence_parent' => ['ohs', 'id'], 'path' => '/user/ohsrisk/assessments/{parent_id}',
            'conditions' => ['module' => 'ohs'], 'outcome' => ['Reviewed', 'Approved'],
        ],
        'aspect-review' => [
            'module' => 'enviaspects', 'award_source' => 'aspect', 'award_category' => 'environment',
            'evidence_parent' => ['environment', 'Eid'], 'path' => '/user/enviaspects/assessments/{parent_id}',
            'conditions' => ['module' => 'aspects'], 'parent_condition_not' => ['status' => 'Archived'], 'outcome' => ['Reviewed', 'Approved Aspect'],
        ],
    ],
];
