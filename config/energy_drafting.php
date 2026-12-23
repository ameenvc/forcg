<?php

return [
    'enpi' => [
        'Production electricity intensity' => 'Track monthly metered electricity for one production line in kWh and finished production in tonnes. Calculate kWh per tonne from totals covering the same boundary and period. Reconcile meter totals against the monthly meter export and log meter or production-line changes.',
        'Warehouse electricity' => 'Track monthly electricity in kWh within the warehouse meter boundary. Lower consumption is better for comparable operating periods. Record occupancy or operating-hour changes and review whether they affect comparability.',
    ],
    'baseline' => [
        'Absolute · stable operating conditions' => 'Example: 120,000 kWh across 12 comparable months gives a baseline of 10,000 kWh per month. In this example enter 10,000 as the coefficient and zero as the intercept. Retain the meter records and explain how comparability was checked.',
        'Intensity · production normalized' => 'Example: 240,000 kWh ÷ 1,200 tonnes = 200 kWh per tonne. At 110 tonnes, expected energy is 22,000 kWh. Enter 200 as the coefficient, zero as the intercept, and document the activity range validated from your data.',
        'Linear · fixed load plus variable load' => 'Example: expected energy = 3,000 kWh + 120 kWh per tonne × production. At 100 tonnes the expected value is 15,000 kWh. Use fitted coefficients and a documented activity range from verified paired meter and production data.',
    ],
];
