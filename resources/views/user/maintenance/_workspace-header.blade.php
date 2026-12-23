@include('user.assessment.header', [
    'assessmentModule' => 'Maintenance management',
    'assessmentTitle' => $maintenanceTitle,
    'assessmentContext' => $maintenanceContext ?? null,
    'assessmentBack' => $maintenanceBack ?? null,
    'assessmentBackLabel' => $maintenanceBackLabel ?? null,
    'assessmentIcon' => 'list',
    'assessmentActive' => $maintenanceSection,
    'assessmentTabs' => [
        ['equipment', 'list', 'Equipment register', route('maintenance.total')],
        ['preventive', 'clipboard', 'Preventive maintenance', url('/user/maintenance/pmfolder')],
        ['testing', 'clipboard', 'Testing plans', url('/user/maintenance/testfolder')],
        ['breakdown', 'list', 'Breakdown maintenance', url('/user/maintenance/breakfolder')],
    ],
])
