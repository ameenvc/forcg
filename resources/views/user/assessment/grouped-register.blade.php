@extends('layouts.backend')
@section('content')
@php
    $filters = array_intersect_key($input, array_flip(['q', 'owner', 'department', 'from', 'to', 'status', 'rating', 'sort', 'rows']));
    $itemLabel = $environmental ? 'aspects' : 'risks';
    $subjectLabel = $environmental ? 'aspect' : 'hazard';
    $columnCount = $environmental ? 11 : 13;
    $exportFilters = $filters + ['layout' => 'grouped', 'items' => 1];
@endphp
<div class="content assessment-results risk-module-page">
    <div class="assessment-connected-panel">
    @include('user.assessment.header', [
        'assessmentModule' => $module, 'assessmentTitle' => $environmental ? 'Grouped aspects register' : 'Grouped risk register', 'assessmentIcon' => 'layers',
        'assessmentContext' => $context, 'assessmentActive' => 'grouped', 'assessmentBack' => $back,
        'assessmentCreate' => $createUrl,
    ])
    <div class="block block-rounded assessment-results-card">
        <form id="assessment-register-filters" class="assessment-table-toolbar" method="get" action="{{ $registerUrl }}">
            <input type="hidden" name="layout" value="grouped">
            @foreach(array_diff_key($filters, ['q' => true, 'rows' => true, 'owner' => true, 'department' => true, 'status' => true, 'rating' => true]) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <div class="assessment-table-toolbar-row">
                <label class="register-search">
                    @include('user.audit.shared.icon', ['auditIcon' => 'search'])
                    <span class="sr-only">Search activities and {{ $itemLabel }}</span>
                    <input class="form-control" type="search" data-assessment-register-search name="q" value="{{ $input['q'] ?? '' }}" placeholder="Search activities and {{ $itemLabel }}…">
                </label>
                <div class="assessment-grouped-tools">
                    <button class="btn btn-outline-primary risk-header-button" type="submit">Search</button>
                    @include('user.assessment.grouped-export-tools', ['exportBase' => $registerUrl, 'exportFilters' => $exportFilters])
                    @if($canSelectRisks)
                        @component('shared.record-management-menu')
                            <button type="button" class="module-record-management-action" data-edit-selected-risks="{{ route('editohs') }}"><i class="fa fa-edit" aria-hidden="true"></i> Edit</button>
                            @if($deletableItems->isNotEmpty())
                                <button type="button" class="module-record-management-action module-record-management-danger" id="delete-grouped-risks"><i class="fa fa-trash" aria-hidden="true"></i> Delete</button>
                            @endif
                        @endcomponent
                    @endif
                    @include('user.assessment.matrix-toolbar', ['environmental' => $environmental])
                </div>
            </div>
            <div class="assessment-table-toolbar-row assessment-table-toolbar-bottom">
                <div class="assessment-grouped-tools">
                    <span><strong>{{ number_format($records->total()) }}</strong> groups</span>
                    <span><strong>{{ number_format((int) $summary->item_count) }}</strong> {{ $itemLabel }} in these groups</span>
                    <span class="assessment-rating assessment-rating-high"><strong>{{ number_format((int) $summary->high_count) }}</strong> {{ $environmental ? 'high significance' : 'high residual' }}</span>
                </div>
                <div class="assessment-table-options">
                    <label>Rows
                        <select class="form-control" name="rows" onchange="this.form.requestSubmit()">
                            @foreach([10, 25, 50, 100] as $size)
                                <option value="{{ $size }}" @if($records->perPage() === $size) selected @endif>{{ $size }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>
        </form>
        <div class="table-responsive" role="region" tabindex="0" aria-label="Grouped {{ $itemLabel }}">
            <table class="assessment-register assessment-grouped-table assessment-aspect-groups table table-vcenter" data-aspect-groups>
                <thead><tr>
                    <th scope="col" class="assessment-group-expander"><span class="sr-only">{{ $canSelectRisks ? 'Expand groups or select risks' : 'Expand groups' }}</span></th>
                    <th scope="col">Reference</th><th scope="col">Activity / {{ $subjectLabel }}</th>
                    <th scope="col" data-native-select>
                        @if($departmentOptions->isNotEmpty())
                            @include('user.assessment.register-column-filter', ['filterName' => 'department', 'filterLabel' => 'Department', 'filterOptions' => $departmentOptions, 'selectedFilter' => $input['department'] ?? null])
                        @else Department @endif
                    </th>
                    <th scope="col">Operating condition</th>
                    <th scope="col">Impact</th>
                    @if($environmental)
                        <th scope="col">Score</th>
                    @else
                        <th scope="col">Current risk score</th><th scope="col">Expected residual risk score</th><th scope="col">{{ config('assessment_fields.labels.monitor') }}</th>
                    @endif
                    <th scope="col" data-native-select>
                        @include('user.assessment.register-column-filter', ['filterName' => 'rating', 'filterLabel' => $environmental ? 'Significance' : 'Residual rating', 'filterOptions' => array_combine(['high', 'medium', 'low'], $ratingLabels), 'selectedFilter' => $activeRating])
                    </th>
                    <th scope="col" data-native-select>
                        @include('user.assessment.register-column-filter', ['filterName' => 'status', 'filterLabel' => 'Review status', 'filterOptions' => $statuses->filter()->mapWithKeys(function ($value) { return [$value => $value]; }), 'selectedFilter' => $input['status'] ?? null])
                    </th>
                    <th scope="col" data-native-select>
                        @include('user.assessment.register-column-filter', ['filterName' => 'owner', 'filterLabel' => 'Assessor / owner', 'filterOptions' => $ownerOptions, 'selectedFilter' => $input['owner'] ?? null])
                    </th>
                    <th scope="col">Actions</th>
                </tr></thead>
                @forelse($records as $record)
                    @php
                        $detail = $assessmentRecordRoute
                            ? route($assessmentRecordRoute, ['assessmentId' => $record->assessment_id])
                            : $registerUrl.'?'.http_build_query(['assessment' => $record->assessment_id]);
                        $groupItems = $groups->get($record->assessment_id, collect());
                        $ownerName = $environmental
                            ? ($environmentalAssessors->get($record->assessment_owner) ?? $record->assessment_owner ?? '—')
                            : ($assessmentPeople['owners']->get($record->assessment_id) ?: ($assessmentPeople['assessors']->get($record->assessment_owner) ?? '—'));
                    @endphp
                    <tbody>
                    <tr class="assessment-group-parent">
                        <td class="assessment-group-expander">
                            @if($groupItems->isNotEmpty())
                                <button type="button" class="btn btn-sm btn-outline-primary assessment-group-toggle" data-aspect-group-toggle
                                    aria-label="Toggle {{ $itemLabel }} for {{ $record->activity ?: 'assessment '.$record->assessment_id }}"
                                    aria-expanded="false" aria-controls="aspect-group-{{ $record->assessment_id }}">
                                    <span class="fa fa-chevron-right" aria-hidden="true"></span>
                                </button>
                            @endif
                        </td>
                        <td>@include('user.assessment.reference', ['environmentalReference' => $environmental, 'itemReference' => false, 'referenceId' => $record->assessment_id, 'referenceUrl' => $detail])</td>
                        <td><a href="{{ $detail }}">{{ $record->activity ?: 'Untitled assessment' }}</a></td>
                        <td>{{ $record->departmentname ?? '—' }}</td>
                        <td colspan="{{ $environmental ? 4 : 6 }}">
                            <span class="assessment-group-count">{{ $record->item_count }} {{ \Illuminate\Support\Str::plural($environmental ? 'aspect' : 'risk', $record->item_count) }}</span>
                            @foreach(['high' => $record->high_count, 'medium' => $record->medium_count, 'low' => $record->low_count] as $band => $count)
                                @if($count)<span class="assessment-rating assessment-rating-{{ $band }}">{{ $count }} {{ $environmental && $band === 'low' ? 'no significance' : $band }}</span>@endif
                            @endforeach
                        </td>
                        <td>@include('shared.tables.workflow-status', ['workflowStatus' => $record->status])</td>
                        <td>{{ $ownerName }}</td>
                        <td>@include('user.assessment.actions', ['links' => $rowActions[$record->assessment_id] ?? [], 'viewRecordUrl' => $detail, 'label' => 'Actions for '.$record->activity])</td>
                    </tr>
                    </tbody>
                    @if($groupItems->isNotEmpty())
                        <tbody id="aspect-group-{{ $record->assessment_id }}" hidden>
                            @foreach($groupItems as $item)
                                <tr>
                                    <td class="assessment-group-expander">
                                        @if($canSelectRisks)
                                            <input type="checkbox" name="id[]" id="{{ $item->item_id }}" @if($deletableItems->has($item->item_id)) data-deletable-item @endif aria-label="Select {{ $item->subject ?: 'risk' }}">
                                        @endif
                                    </td>
                                    <td>@include('user.assessment.reference', ['environmentalReference' => $environmental, 'itemReference' => true, 'referenceId' => $item->item_id, 'parentReferenceId' => $record->assessment_id, 'parentReferenceUrl' => $detail, 'referenceUrl' => $detail])</td>
                                    <th scope="row"><a href="{{ $detail }}">{{ $item->subject ?: 'Untitled item' }}</a></th>
                                    <td>{{ $record->departmentname ?? '—' }}</td>
                                    <td>{{ $item->ER ?: '—' }}</td>
                                    <td>{{ $item->impact ?: '—' }}</td>
                                    @if($environmental)
                                        <td>{{ $item->total ?? '—' }}</td>
                                    @else
                                        <td>{{ $item->OrR ?? '—' }}</td>
                                        <td>{{ $item->RR ?? '—' }}</td>
                                        <td>{{ $item->monitor ?: '—' }}</td>
                                    @endif
                                    <td>@include('user.assessment.rating', ['rating' => $item->rating])</td>
                                    <td>@include('shared.tables.workflow-status', ['workflowStatus' => $item->item_status ?? $record->status])</td>
                                    <td>{{ $ownerName }}</td>
                                    <td>
                                        <div class="module-row-action-group">
                                            @include('user.assessment.actions', ['links' => $itemActions[$item->item_id] ?? [], 'viewRecordUrl' => $detail, 'viewRecordItem' => $item->item_id, 'deleteRecordId' => $deletableItems->has($item->item_id) ? $item->item_id : null, 'label' => 'Actions for '.($item->subject ?: $subjectLabel)])
                                            @include('user.assessment.preview-button', ['detailUrl' => $detail, 'previewItem' => $item->item_id, 'previewLabel' => $item->subject])
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endif
                @empty
                    <tbody><tr><td colspan="{{ $columnCount }}">No groups match these filters.</td></tr></tbody>
                @endforelse
            </table>
        </div>
        @include('user.assessment.table-footer', ['paginator' => $records, 'rowLabel' => 'groups'])
    </div>
    </div>
</div>
<script defer src="{{ asset('js/assessment-aspect-groups.js') }}?v={{ filemtime(public_path('js/assessment-aspect-groups.js')) }}"></script>
@if($canSelectRisks && $deletableItems->isNotEmpty())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @include('user.assessment.delete-selected-script', ['deleteButton' => '#delete-grouped-risks', 'deleteRoute' => 'deleteohs', 'deleteSelection' => 'input[name="id[]"][data-deletable-item]:checked'])
        });
    </script>
@endif
@endsection
