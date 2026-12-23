@include('user.assessment.header', [
    'assessmentModule' => 'Waste management',
    'assessmentTitle' => $wasteTitle,
    'assessmentContext' => $wasteContext ?? null,
    'assessmentBack' => $wasteBack ?? null,
    'assessmentBackLabel' => $wasteBackLabel ?? null,
    'assessmentIcon' => 'list',
    'assessmentActive' => $wasteSection,
    'assessmentTabs' => [
        ['register', 'list', 'Waste register', route('waste.register')],
        ['transfers', 'clipboard', 'Transfer requests', url('/user/waste/transferrequest')],
        ['analysis', 'chart', 'Analysis', url('/user/waste/analysis')],
    ],
])
