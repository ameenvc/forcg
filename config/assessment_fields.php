<?php

return [
    'labels' => [
        'R_NR_EM' => 'Work condition', 'hazards' => 'Hazard', 'affect' => 'Who or what could be harmed',
        'control' => 'Existing controls', 'additional' => 'Additional controls', 'monitor' => 'Monitoring',
        'OrS' => 'Current severity', 'OrL' => 'Current likelihood',
        'OrR' => 'Current risk score', 'RR' => 'Expected residual risk score',
        'RS' => 'Expected residual severity', 'RL' => 'Expected residual likelihood',
        'enviaspects' => 'Environmental aspect', 'ER' => 'Operating condition', 'potential' => 'Potential impact',
        'details' => 'Impact details', 'obligation_reference' => 'Applicable obligation',
        'A' => 'Probability', 'B' => 'Consequence', 'C' => 'Regulatory weight', 'D' => 'Quantity', 'E' => 'Control weight',
    ],
    'prompts' => [
        'hazards' => 'Task step, hazard and what could happen',
        'affect' => 'Who is exposed and what injury or illness could result?',
        'enviaspects' => 'Activity or source that interacts with the environment',
        'potential' => 'Environmental change or harm',
        'details' => 'Pathway, affected receptor, quantity with unit and frequency',
        'control' => 'Safeguards already in place',
        'additional' => 'Safeguards to put in place',
        'monitor' => 'Example: The shift supervisor checks the machine guard before each shift.',
        'obligation_reference' => 'Permit, legal requirement or applicable limit',
    ],
    'help' => [
        'monitor' => 'Explain how you’ll check that the controls are working. Include what to check, how often, and which role is responsible.',
    ],
];
