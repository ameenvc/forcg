@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<script src="{{ versionedCache('js/objective-departments.js') }}" defer></script>
<div class="content objective-workspace risk-module-page">
    @include('user.objectives.shared.header', [
        'objectivePageTitle' => 'Objectives by department', 'objectivePageKind' => 'table',
        'objectiveGlobalPage' => true, 'objectiveShowAi' => false, 'objectiveNav' => 'departments',
    ])

    <section class="objective-department-list" data-department-dashboard aria-label="Department objectives">
        <div class="objective-department-toolbar">
            @include('user.objectives.insights.cycle-navigation', [
                'cycleBaseUrl' => route('objectives.departments'),
                'cycleLabels' => ['current' => 'Current objectives', 'historical' => 'Past objectives'],
            ])
            <label class="objective-department-search" hidden>
                <span class="sr-only">Search departments</span>
                <input type="search" placeholder="Search departments" data-department-search>
            </label>
        </div>

        @php
            [$activeDepartments, $emptyDepartments] = $snapshot['departments']->partition(fn ($department) => $department['counts']['total'] > 0);
            $totals = $snapshot['totals'];
            $allDepartments = ['id' => null, 'name' => 'All departments', 'counts' => $snapshot['totals'],
                'last_report' => $snapshot['last_report'], 'has_reports' => $snapshot['has_reports']];
        @endphp

        <dl class="objective-department-summary" aria-label="Selected cycle totals">
            <div data-count-kind="total"><dt>Total objectives</dt><dd>{{ number_format($totals['total']) }}</dd></div>
            <div data-count-kind="approved"><dt>Approved</dt><dd>{{ number_format($totals['approved']) }}</dd></div>
            <div data-count-kind="unapproved"><dt>Unapproved</dt><dd>{{ number_format($totals['total'] - $totals['approved']) }}</dd></div>
            <div><dt>Approved objectives reported</dt><dd>{{ number_format($totals['reported']) }} <small>of {{ number_format($totals['approved']) }}</small></dd></div>
        </dl>

        <div class="objective-department-table-layout">
            <table class="objective-department-list-table" aria-label="Objectives by department summary" role="table">
                <colgroup>
                    <col>
                    <col class="objective-department-count-column">
                    <col class="objective-department-coverage-column">
                    <col class="objective-department-date-column">
                    <col class="objective-department-status-column">
                    <col class="objective-department-action-column">
                </colgroup>
                <thead role="rowgroup">
                    <tr><th scope="col">Department</th><th scope="col">Objectives</th><th scope="col">Reporting coverage</th><th scope="col">Last report</th><th scope="col">Target status</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse($activeDepartments as $department)
                        @include('user.objectives.shared.department-summary-row', ['department' => $department, 'isTotal' => false])
                    @empty
                        <tr class="objective-department-empty-row"><td colspan="6">No departments have objectives in this cycle.</td></tr>
                    @endforelse
                </tbody>
                <tfoot role="rowgroup">
                    @include('user.objectives.shared.department-summary-row', ['department' => $allDepartments, 'isTotal' => true])
                </tfoot>
            </table>
        </div>
        @if($emptyDepartments->isNotEmpty())
            <details class="objective-empty-departments" data-empty-departments>
                <summary>Departments without objectives <span data-empty-department-count>{{ number_format($emptyDepartments->count()) }}</span></summary>
                <ul>
                    @foreach($emptyDepartments as $department)
                        <li data-department-name="{{ $department['name'] }}">
                            <a href="{{ route('objectives.portfolio', $filters + ['department' => $department['id'] ?? 'unrecorded']) }}">{{ $department['name'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
        <p class="objective-analysis-caption" data-department-no-match role="status" hidden>No matching departments.</p>
        <p class="objective-method-note">Target status uses the latest reported result for each approved objective. Unapproved includes every record outside the Approved stage. Last report uses the latest recorded reporting date for an objective with a result.</p>
    </section>
</div>
@endsection
