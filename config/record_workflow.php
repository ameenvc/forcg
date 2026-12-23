<?php

return [
    'modules' => [
        'incident' => [
            'Incident Management', 'fa-clipboard-check', [
                ['user/incidents/register', 'Incident register', 'list'],
                ['user/incident/correactions', 'Corrective actions', 'clipboard'],
                ['user/incidents/closed/incidents', 'Closed incidents', 'check'],
                ['user/incident/closedcorrections', 'Closed actions', 'check'],
                ['user/operational/incident/analysis', 'Analysis', 'chart'],
            ],
        ],
        'emergency' => [
            'Emergency Response', 'fa-briefcase-medical', [
                ['user/emergencyresponse/register', 'Emergency response register', 'list'],
                ['user/operational/emergency/analysis', 'Analysis', 'chart'],
            ],
        ],
        'calibration' => [
            'Calibration Management', 'fa-tools', [
                ['user/calibration/analysis', 'Calibration Overview', 'chart'],
                ['user/calibrationmgmt', 'Instrument register', 'list'],
                ['user/calibration/under-list', 'Under calibration', 'clipboard'],
            ],
        ],
    ],
];
