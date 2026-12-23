@extends('layouts.backend')
@section('content')
@php
    $normalize = function ($counts) {
        $normalized = [];
        foreach ($counts as $label => $count) {
            $label = trim((string) $label) ?: 'Not recorded';
            $normalized[$label] = ($normalized[$label] ?? 0) + (int) $count;
        }
        return $normalized;
    };
    $workload = $complianceOverview['workload'] ?? null;
    $legalStatuses = $normalize($workload['statuses'] ?? $analysisStatuses ?? []);
    $licenceStatuses = $normalize($analysisLicenseStatuses ?? [
        'Active' => $activeLicense, 'Near to expiry' => $nearToExpiryLicense, 'Expired' => $expired,
    ]);
    $departmentCounts = function ($values) use ($depcode) {
        $counts = [];
        $values = collect($values)->values();
        foreach (collect($depcode)->values() as $index => $label) {
            $label = $label ?: 'Department '.($index + 1);
            if (array_key_exists($label, $counts)) $label .= ' · '.($index + 1);
            $counts[$label] = (int) $values->get($index);
        }
        arsort($counts);
        return array_filter($counts);
    };
    $comparison = [
        'labels' => collect($dept_codes_with_at_least_one_requirement ?? [])->values()->all(),
        'datasets' => [
            ['label' => 'Complied', 'data' => collect($complied_ones ?? [])->values()->all()],
            ['label' => 'Not complied', 'data' => collect($not_complied_ones ?? [])->values()->all()],
            ['label' => 'Partially complied', 'data' => collect($partially_complied_ones ?? [])->values()->all()],
        ],
    ];
    if ($workload !== null) {
        $comparison['labels'] = array_keys($workload['departmentOutcomes']);
        foreach ($comparison['datasets'] as &$dataset) {
            $dataset['data'] = array_column($workload['departmentOutcomes'], ucwords($dataset['label']));
        }
        unset($dataset);
    }
    if (isset($licenceRenewals)) {
        $totalLicences = array_sum($licenceRenewals['buckets']);
        $licenceStatuses = [
            'Expired' => $licenceRenewals['expired'],
            'Due within 30 days' => $licenceRenewals['due30'],
            'Expires after 30 days' => $totalLicences - $licenceRenewals['expired'] - $licenceRenewals['due30'] - $licenceRenewals['missing'],
            'Missing or invalid expiry' => $licenceRenewals['missing'],
        ];
    }
    $gaps = [];
    foreach ($comparison['labels'] as $index => $department) {
        $count = ($comparison['datasets'][1]['data'][$index] ?? 0) + ($comparison['datasets'][2]['data'][$index] ?? 0);
        if (!$count) continue;
        $label = $department ?: 'Department '.($index + 1);
        if (array_key_exists($label, $gaps)) $label .= ' · '.($index + 1);
        $gaps[$label] = $count;
    }
    $chartData = [
        'renewals' => $licenceRenewals['buckets'] ?? [],
        'evaluationComparison' => $comparison,
        'evaluationTrend' => collect($complianceOverview['trend'] ?? [])->mapWithKeys(
            fn ($count, $month) => [\Carbon\Carbon::parse($month.'-01')->format('M Y') => $count]
        )->all(),
        'evaluationTrendYearly' => collect($complianceOverview['yearlyTrend'] ?? [])->mapWithKeys(
            fn ($count, $year) => [$year === today('Asia/Riyadh')->year ? $year.' YTD' : $year => $count]
        )->all(),
    ];
@endphp
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
<script src="{{ asset('js/plugins/chart.js/Chart.min.js') }}"></script>
<script src="{{ versionedCache('js/overview-bar-values.js') }}"></script>
<div class="content risk-module-page compliance-workspace compliance-analysis-page" data-compliance-page="analysis">
    @include('user.compliance.shared.header', ['complianceTab' => 'analysis', 'complianceTitle' => 'Compliance Overview', 'complianceSubtitle' => 'Legal status, ownership and licence renewal priorities.'])
    @isset($complianceOverview)
        @include('user.compliance.overview-workload')
    @else
        @include('shared.forms.analysis-toolbar')
    @endisset
    <div class="record-workflow">
        <div class="corrective-analysis-overview">
            @if(isset($complianceOverview['trend']) || isset($licenceRenewals))
                <div class="corrective-analysis-grid corrective-workload-grid overview-chart-grid mb-3 @unless(isset($complianceOverview['trend'], $licenceRenewals)) d-block @endunless">
                    @isset($complianceOverview['trend'])
                        @include('user.compliance.evaluation-trend', ['periods' => $complianceOverview['trendPeriods']])
                    @endisset
                    @isset($licenceRenewals)
                        @include('user.compliance.renewal-workload')
                    @endisset
                </div>
            @endif
            <div class="corrective-analysis-section-heading mt-3">
                <h2>Current workload</h2>
                @if($workload !== null)
                    <p class="corrective-workload-caption">Legal charts use the selected creation year and the requirements you can access. Licence charts cover all licences and permits in the register.</p>
                @endif
            </div>
            <div class="corrective-analysis-grid corrective-workload-grid overview-chart-grid mb-3">
                @foreach([
                    ['legal-status', 'Legal status distribution', 'recorded requirements', $legalStatuses, ['Complied' => '#3b9e86', 'Not Complied' => '#e85d76', 'Partially Complied' => '#e6b04b', 'Under Review' => '#596bb0']],
                    ['licence-validity', 'Licence validity', 'licences and permits', $licenceStatuses, ['Active' => '#3b9e86', 'Near to expiry' => '#e6b04b', 'Expired' => '#e85d76', 'Due within 30 days' => '#e6b04b', 'Expires after 30 days' => '#3b9e86', 'Missing or invalid expiry' => '#8e9bb1']],
                ] as [$id, $title, $unit, $counts, $colors])
                    @include('user.record-workflow.overview-distribution', [
                        'chart' => ['labels' => array_keys($counts), 'series' => ['Records' => array_values($counts)]],
                        'distributionId' => 'compliance-'.$id, 'distributionTitle' => $title,
                        'distributionUnit' => $unit, 'distributionColors' => $colors,
                    ])
                @endforeach
                @foreach([
                    ['legal-departments', 'Legal requirements by department', 'Excludes entries under review.', $workload['departmentCounts'] ?? $departmentCounts($due_collect)],
                    ['licence-departments', 'Licences by department', 'Grouped by the department of the linked legal requirement.', $departmentCounts($allLicensePermits_collect)],
                ] as [$id, $title, $note, $counts])
                    @include('user.record-workflow.ranked-counts', [
                        'rankedTitleId' => 'compliance-'.$id,
                        'chart' => ['title' => $title, 'note' => $note, 'labels' => array_keys($counts), 'series' => ['Records' => array_values($counts)]],
                    ])
                @endforeach
                @include('user.corrective.pareto-panel', [
                    'paretoGroup' => 'department', 'paretoKey' => 'compliance-gaps', 'initialMode' => 'open',
                    'openCounts' => $gaps, 'lateCounts' => [], 'paretoFixedLabel' => 'Compliance gaps',
                    'paretoNote' => 'Requirements recorded as not complied or partially complied.',
                ])
                <section class="corrective-analysis-panel" aria-labelledby="compliance-outcomes">
                    <h3 id="compliance-outcomes">Evaluation outcomes by department</h3>
                    <p class="corrective-workload-caption">Complied, not complied and partially complied requirements by department.</p>
                    @if($comparison['labels'])
                        <div class="corrective-analysis-chart"><canvas data-compliance-chart="evaluationComparison" role="img" aria-labelledby="compliance-outcomes"></canvas></div>
                        <details class="corrective-trend-counts">
                            <summary>View chart counts</summary>
                            @include('user.record-workflow.operational-chart-counts', [
                                'categoryLabel' => 'Department',
                                'chart' => ['labels' => $comparison['labels'], 'series' => array_column($comparison['datasets'], 'data', 'label')],
                            ])
                        </details>
                    @else
                        <p class="corrective-workload-caption">No evaluated departmental records.</p>
                    @endif
                </section>
            </div>
            @php
                $owners = [];
                $ownerRows = $workload['owners'] ?? $responsibilities->mapWithKeys(fn ($person) => [
                    $person->responsibility => ['name' => $responsibleNames[$person->responsibility] ?? $person->responsibility, 'count' => (int) $person->CNT],
                ])->all();
                foreach ($ownerRows as $identity => $owner) {
                    $label = $owner['name'];
                    if (array_key_exists($label, $owners)) $label .= ' · '.$identity;
                    $owners[$label] = $owner['count'];
                }
                $agreement = $workload === null ? $percent
                    : round(100 * $workload['agreed'] / max(1, $complianceOverview['total']));
                arsort($owners);
            @endphp
            <div class="corrective-analysis-grid corrective-workload-grid overview-chart-grid">
                @isset($licenceRenewals)
                    @include('user.compliance.expiry-horizon')
                @endisset
                @include('user.record-workflow.ranked-counts', [
                    'rankedTitleId' => 'compliance-owners',
                    'chart' => ['title' => 'Requirements by responsible person', 'note' => 'HOD agreement is recorded for '.$agreement.'% of requirements. Agreement and evaluation are separate statuses.', 'labels' => array_keys($owners), 'series' => ['Records' => array_values($owners)]],
                ])
            </div>
        </div>
    </div>
    <script type="application/json" data-compliance-analysis>@json($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</div>
@endsection
