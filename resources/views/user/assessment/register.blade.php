@extends('layouts.backend')

@section('content')
@php
    $filters = array_intersect_key($input, array_flip(['q', 'status', 'rating', 'sort', 'items', 'department', 'from', 'to', 'opened_year', 'rows', 'work', 'attention', 'archived', 'owner']));
    $environmental = $itemName === 'Aspects';
    $columnCount = $itemView ? ($environmental ? 11 : 13) : 8;
    $dateFilters = array_filter(array_intersect_key($filters, ['from' => true, 'to' => true, 'opened_year' => true]));
    $base = $itemName === 'Risks' ? 'user/ohsrisk' : 'user/enviaspects';
    $tabs = [
        ['register', 'list', 'Assessments', $registerUrl.'?'.http_build_query(array_diff_key($filters, ['items' => true, 'work' => true, 'archived' => true]))],
        ['items', 'clipboard', 'All '.strtolower($itemName), $registerUrl.'?'.http_build_query(array_merge(array_diff_key($filters, ['work' => true, 'archived' => true]), ['items' => 1]))],
        ['work', 'clipboard', 'My work', $registerUrl.'?work=1'],
        ['departments', 'users', 'Departments', url($base.'/folder')],
        ['analysis', 'chart', 'Analysis', url($base.'/analysis')],
    ];
    if ($archiveAccess) {
        $tabs[] = ['archive', 'layers', 'Archive', $registerUrl.'?archived=1'];
    }
    $groupedBase = $hasGroupedView ? $registerUrl : url($base.($itemName === 'Risks' ? '/masterlist' : '/all'));
    $tabs[] = ['grouped', 'layers', 'Grouped view', $groupedBase.'?layout=grouped'];
@endphp
<div class="content assessment-results risk-module-page">
    <div class="assessment-connected-panel">
@include('user.assessment.header', [
    'assessmentModule' => $module,
    'assessmentTitle' => isset($filters['work']) ? 'My assessment work' : ($archived ? 'Archived assessments' : ($itemView ? 'All '.strtolower($itemName) : ($itemName === 'Risks' ? 'OHS risk assessment register' : 'Environmental assessment register'))),
    'assessmentIcon' => 'list',
    'assessmentContext' => $context,
    'assessmentCreate' => $archived ? null : $createUrl,
    'assessmentBack' => $back,
    'assessmentBackLabel' => 'Back to browse',
    'assessmentTabs' => $tabs,
    'assessmentActive' => $archived ? 'archive' : (isset($filters['work']) ? 'work' : ($itemView ? 'items' : 'register')),
])
    @include('user.assessment.notices')
    @if(isset($filters['work']) && $followupsAvailable)
        <nav class="assessment-table-tabs mb-2" aria-label="My work filters">
            <a href="{{ $registerUrl }}?work=1" @unless(isset($filters['attention'])) aria-current="page" @endunless>All my work</a>
            <a href="{{ $registerUrl }}?work=1&amp;attention=overdue" @if(($filters['attention'] ?? null) === 'overdue') aria-current="page" @endif>My overdue actions</a>
        </nav>
    @endif
    <div class="block block-rounded assessment-results-card">
        <form id="assessment-register-filters" method="get" action="{{ $registerUrl }}" class="risk-module-form assessment-table-toolbar">
            @if(isset($filters['attention']))
                <input type="hidden" name="attention" value="{{ $filters['attention'] }}">
                <p class="mb-2">{{ ['unsubmitted' => 'Assessments with follow-ups awaiting submission', 'review' => 'Assessments awaiting a workflow decision', 'verification' => 'Assessments with follow-ups awaiting verification', 'overdue' => 'Assessments with overdue follow-up actions', 'evidence' => 'High-rated items missing verified follow-up evidence', 'aging' => 'Assessments created at least 30 days ago and awaiting a decision'][$filters['attention']] }}
                    <a href="{{ $registerUrl }}?{{ http_build_query(array_diff_key($filters, ['attention' => true])) }}">Clear filter</a>
                </p>
            @endif
            @if($archived)<input type="hidden" name="archived" value="1">@endif
            @if(isset($filters['work']))<input type="hidden" name="work" value="1">@endif
            @if($itemView)<input type="hidden" name="items" value="1">@endif
            @foreach($dateFilters as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <div class="assessment-table-toolbar-row">
                <label class="register-search">
                    @include('user.audit.shared.icon', ['auditIcon' => 'search'])
                    <span class="sr-only">Search the register</span>
                    <input class="form-control" type="search" data-assessment-register-search id="assessment-search" name="q" value="{{ $input['q'] ?? '' }}" placeholder="{{ $itemView ? ($environmental ? 'Search aspects or references…' : 'Search hazards or references…') : 'Search activities or assessment references…' }}">
                </label>
                <div class="assessment-table-tools">
                    <button type="submit" class="btn btn-outline-primary risk-header-button">Search</button>
                    @include('user.assessment.grouped-export-tools', ['exportBase' => $registerUrl, 'exportFilters' => $filters])
                    @include('user.assessment.matrix-toolbar', ['environmental' => $itemName === 'Aspects'])
                </div>
            </div>
            <div class="assessment-table-toolbar-row assessment-table-toolbar-bottom">
        <nav class="assessment-table-tabs" aria-label="Priority filters">
            @php
                $priorityBase = array_diff_key($filters, ['status' => true, 'rating' => true]);
                $priorityViews = [
                    ['All', 'all_count', [], empty($input['status']) && $activeRating === null],
                    ['Pending review', 'pending_count', ['status' => 'Review Pending'], ($input['status'] ?? '') === 'Review Pending' && $activeRating === null],
                    ['Changes requested', 'returned_count', ['status' => 'Rejected'], ($input['status'] ?? '') === 'Rejected' && $activeRating === null],
                    [$itemName === 'Risks' ? 'High residual risk' : 'High significance', 'high_count', ['rating' => 'high'], empty($input['status']) && $activeRating === 'high'],
                ];
                if ($archived) {
                    $priorityViews = [$priorityViews[0]];
                } elseif ($itemName === 'Aspects') {
                    $priorityViews[] = ['Awaiting approval', 'approval_count', ['status' => 'Reviewed'], ($input['status'] ?? '') === 'Reviewed' && $activeRating === null];
                }
            @endphp
            @foreach($priorityViews as [$label, $countKey, $priority, $active])
                <a href="{{ $registerUrl }}?{{ http_build_query(array_merge($priorityBase, $priority)) }}" @if($active) aria-current="page" @endif>{{ $label }} <span class="assessment-tab-count {{ $countKey === 'high_count' ? 'assessment-rating-high' : '' }}">{{ number_format((int) ($priorityCounts->$countKey ?? 0)) }}</span></a>
            @endforeach
        </nav>

                <div class="assessment-table-tools assessment-table-options">
                    <span class="module-toolbar-count" hidden>{{ $records->total() }} {{ $itemView ? strtolower($itemName) : 'assessments' }}</span>
                    <label class="module-toolbar-sort" for="assessment-sort" hidden>Sort
                <select class="form-control" name="sort" id="assessment-sort" onchange="this.form.requestSubmit()">
                    @foreach(['reference' => 'Reference', 'activity' => 'Activity', 'department' => 'Department', 'status' => 'Review status'] as $key => $label)
                        <option value="{{ $key }}" @if(($input['sort'] ?? 'reference') === $key) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>

                    </label>
                    <label for="assessment-rows">Rows
                        <select class="form-control" name="rows" id="assessment-rows" onchange="this.form.requestSubmit()">
                            @foreach([10, 25, 50, 100] as $size)
                                <option value="{{ $size }}" @if((int) ($input['rows'] ?? 25) === $size) selected @endif>{{ $size }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>
            @if($dateFilters)
                <div class="assessment-table-toolbar-row assessment-table-date-note">
                    <small>@if(isset($input['opened_year'])) Created in {{ $input['opened_year'] }}. @endif
                        @if(isset($input['from']) || isset($input['to']))
                            Created {{ $input['from'] ?? 'any time' }} through {{ $input['to'] ?? 'any time' }}.
                        @endif
                        <a href="{{ $registerUrl }}?{{ http_build_query(array_diff_key($filters, ['from' => true, 'to' => true, 'opened_year' => true])) }}">Clear dates</a>
                    </small>
                </div>
            @endif
        </form>
        <div class="table-responsive">
            <table class="assessment-register {{ $itemView ? 'assessment-item-register' : '' }} table table-vcenter">
                <thead><tr>
                    <th scope="col">Reference</th>
                    <th scope="col">{{ $itemView ? ($environmental ? 'Environmental aspect' : 'Hazard') : 'Activity' }}</th>
                    <th scope="col" data-native-select>
                        @if($departmentOptions->isNotEmpty())
                            @include('user.assessment.register-column-filter', ['filterName' => 'department', 'filterLabel' => 'Department', 'filterOptions' => $departmentOptions, 'selectedFilter' => $input['department'] ?? null])
                        @else
                            Department
                        @endif
                    </th>
                    <th scope="col" data-native-select>
                        @include('user.assessment.register-column-filter', ['filterName' => 'status', 'filterLabel' => 'Review status', 'filterOptions' => $statuses->filter()->mapWithKeys(function ($value) { return [$value => $value]; }), 'selectedFilter' => $input['status'] ?? null])
                    </th>
                    @if($itemView)
                        <th scope="col">{{ $environmental ? 'Operating condition' : 'Work condition' }}</th>
                        <th scope="col">{{ config('assessment_fields.labels.'.($environmental ? 'potential' : 'affect')) }}</th>
                        @if($environmental)
                            <th scope="col">Significance score</th>
                        @else
                            <th scope="col">Current risk score</th>
                            <th scope="col">Expected residual risk score</th>
                            <th scope="col">{{ config('assessment_fields.labels.monitor') }}</th>
                        @endif
                    @endif
                    <th scope="col" data-native-select>
                        @include('user.assessment.register-column-filter', [
                            'filterName' => 'rating',
                            'filterLabel' => $itemView ? ($environmental ? 'Significance' : 'Residual rating') : $itemName,
                            'filterOptions' => array_combine(['high', 'medium', 'low'], $ratingLabels),
                            'selectedFilter' => $activeRating,
                        ])
                    </th>
                    <th scope="col" data-native-select>
                        @include('user.assessment.register-column-filter', ['filterName' => 'owner', 'filterLabel' => 'Assessor / owner', 'filterOptions' => $ownerOptions, 'selectedFilter' => $input['owner'] ?? null])
                    </th>
                    <th scope="col">Quick view</th>
                    <th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                @forelse($records as $record)
                    @php
                        $detail = $assessmentRecordRoute
                            ? route($assessmentRecordRoute, ['assessmentId' => $record->assessment_id] + ($archived ? ['archived' => 1] : []))
                            : $registerUrl.'?'.http_build_query(array_merge($filters, ['assessment' => $record->assessment_id, 'from_page' => $records->currentPage()]));
                        $links = $itemView ? ($itemActions[$record->item_id] ?? []) : ($rowActions[$record->assessment_id] ?? []);
                        if ($itemView && !$archived) {
                            $links = ['Open full record' => $detail] + $links;
                        }
                    @endphp
                    <tr>
                        <td>@include('user.assessment.reference', ['environmentalReference' => $itemName === 'Aspects', 'itemReference' => $itemView, 'referenceId' => $itemView ? $record->item_id : $record->assessment_id, 'parentReferenceId' => $record->assessment_id, 'parentReferenceUrl' => $detail, 'referenceUrl' => $detail])</td>
                        <td>
                            @if($itemView)
                                <a href="{{ $detail }}">{{ $record->subject ?: 'Untitled item' }}</a>
                            @else
                                <a href="{{ $detail }}">{{ $record->activity ?: 'Untitled assessment' }}</a>
                            @endif
                        </td>
                        <td>{{ $record->departmentname ?? '—' }}</td>
                        <td>@include('shared.tables.workflow-status', ['workflowStatus' => $record->status])</td>
                        @if($itemView)
                            <td>{{ $record->ER ?: '—' }}</td>
                            <td>{{ $record->impact ?: '—' }}</td>
                            @if($environmental)
                                <td>{{ $record->total ?? '—' }}</td>
                            @else
                                <td>{{ $record->OrR ?? '—' }}</td>
                                <td>{{ $record->RR ?? '—' }}</td>
                                <td>{{ $record->monitor ?: '—' }}</td>
                            @endif
                            <td>@include('user.assessment.rating', ['rating' => $record->rating])</td>
                        @else
                            <td>
                                <span>{{ $record->item_count }} total</span>
                                @foreach(['high' => $record->high_count, 'medium' => $record->medium_count, 'low' => $record->low_count] as $band => $count)
                                    @if($count)
                                        <span class="assessment-rating assessment-rating-{{ $band }}">{{ $count }} {{ $itemName === 'Aspects' && $band === 'low' ? 'no significance' : $band }}</span>
                                    @endif
                                @endforeach
                            </td>
                        @endif
                        <td>
                            @if($itemName === 'Risks')
                                {{ $assessmentPeople['owners']->get($record->assessment_id) ?: ($assessmentPeople['assessors']->get($record->assessment_owner) ?? '—') }}
                            @else
                                {{ $environmentalAssessors->get($record->assessment_owner) ?? $record->assessment_owner ?? '—' }}
                            @endif
                        </td>
                        <td>@unless($archived)@include('user.assessment.preview-button', [
                            'detailUrl' => $detail,
                            'previewItem' => $itemView ? $record->item_id : null,
                            'previewLabel' => $itemView ? $record->subject : $record->activity,
                        ])@endunless</td>
                        <td>@include('user.assessment.actions', [
                            'links' => $links,
                            'viewRecordUrl' => !$archived ? $detail : null,
                            'viewRecordItem' => $itemView ? $record->item_id : null,
                            'deleteRecordId' => $itemView && $deletableItems->has($record->item_id) ? $record->item_id : null,
                            'label' => 'Actions for '.($itemView ? $record->reference : $record->assessment_reference),
                        ])</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $columnCount }}" class="text-center">No {{ $itemView ? strtolower($itemName) : 'assessments' }} match this view.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('user.assessment.table-footer', ['paginator' => $records, 'rowLabel' => $itemView ? strtolower($itemName) : 'assessments'])
    </div>
    </div>
</div>
@endsection
