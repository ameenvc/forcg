@extends('layouts.backend')

@section('content')
<div class="content assessment-results risk-module-page" data-department-directory data-entry-label="{{ strtolower($title) }}">
    <div class="assessment-connected-panel">
@include('user.assessment.header', [
    'assessmentModule' => $directoryModule ?? 'Health & Safety Risk',
    'assessmentTitle' => $context ? $title.' · '.$context : 'Browse '.strtolower($title),
    'assessmentIcon' => 'list',
    'assessmentActive' => 'departments',
    'assessmentCreate' => $directoryCreate ?? null,
    'assessmentBack' => $back,
    'assessmentBackLabel' => 'Back to '.($title === 'Subdivisions' ? 'divisions' : 'departments'),
])
@php($hasSignificance = ($directoryModule ?? '') === 'Environmental Aspects' && $title === 'Departments')
@php($hasMetrics = in_array($title, ['Locations', 'Departments'], true))
    <div class="block block-rounded assessment-results-card">
        <div class="assessment-filters assessment-directory-toolbar risk-module-form">
            <div data-directory-filters hidden>
                <label class="register-search">
                    @include('user.audit.shared.icon', ['auditIcon' => 'search'])
                    <span class="sr-only">Search {{ strtolower($title) }}</span>
                    <input class="form-control" type="search" id="department-search" placeholder="Search {{ strtolower($title) }}…">
                </label>
            </div>
            <span data-department-count role="status">{{ $entries->count() }} {{ strtolower($title) }}</span>
            <div data-directory-sort hidden>
                <label for="department-sort">Sort by</label>
                <select class="form-control" id="department-sort">
                    @if($hasSignificance)<option value="attention">Needs attention</option>@endif
                    <option value="name">Name (A–Z)</option>
                    @if($hasMetrics)
                        <option value="count">Most assessments</option>
                        <option value="review">Most recently reviewed</option>
                    @endif
                </select>
            </div>
            <label class="assessment-rows-label" data-directory-pagination hidden>Rows
                <select class="form-control" data-directory-limit>
                    <option>10</option><option selected>25</option><option>50</option><option>100</option>
                </select>
            </label>
        </div>
        <div class="table-responsive">
            <table class="assessment-register department-directory-table table table-vcenter mb-0">
                <thead><tr>
                    <th scope="col">
                        <span data-directory-show-label>{{ $title === 'Departments' ? 'Department' : 'Name' }}</span>
                        @if($hasMetrics)
<select class="assessment-column-filter" id="department-filter" aria-label="Show {{ strtolower($title) }}" hidden>
                            <option value="all">{{ $title === 'Departments' ? 'Department' : 'Name' }} · All</option>
                            @foreach($entries->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $entry)
                                <option value="name:{{ $entry['name'] }}">{{ $entry['name'] }}</option>
                            @endforeach
                        </select>
                        @endif
                    </th>
                    @if($hasMetrics)
                        <th scope="col">@include('user.assessment.directory-filter',['label'=>'Assessments', 'metric'=>'count'])</th>
                        @if($hasSignificance)<th scope="col">@include('user.assessment.directory-filter',['label'=>'High significance', 'metric'=>'high'])</th>@endif
                        @if($title === 'Departments')<th scope="col">@include('user.assessment.directory-filter',['label'=>'Pending review', 'metric'=>'pending'])</th>@endif
                        <th scope="col">@include('user.assessment.directory-filter',['label'=>'Last review', 'metric'=>'review', 'present'=>'Review recorded', 'absent'=>'No review recorded'])</th>
                    @endif
                </tr></thead>
                <tbody>
                    @foreach($entries->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $entry)
                        <tr data-department-row data-count="{{ $entry['count'] ?? 0 }}" data-review="{{ $entry['review'] ?? '' }}" data-pending="{{ $entry['pending'] ?? 0 }}" data-high="{{ $entry['high'] ?? 0 }}">
                            <th scope="row">
                                <a href="{{ $entry['url'] }}">{{ $entry['name'] }}</a>
                                @if(!empty($entry['register_url']))
                                    <a class="btn btn-sm btn-outline-primary ml-2" href="{{ $entry['register_url'] }}">View division register</a>
                                @endif
                            </th>
                            @if($hasMetrics)
                                <td>{{ $entry['count'] }}</td>
                                @if($hasSignificance)<td><span class="assessment-rating assessment-rating-high">{{ $entry['high'] }}</span></td>@endif
                                @if($title === 'Departments')
                                    <td>
                                        @if($entry['pending'])
                                            <a href="{{ $entry['url'].'?'.http_build_query(['status' => 'Review Pending']) }}" aria-label="{{ $entry['pending'] }} assessments pending review in {{ $entry['name'] }}">{{ $entry['pending'] }}</a>
                                        @else
                                            0
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    @if($entry['review'])
                                        <time datetime="{{ $entry['review'] }}">{{ date('d M Y', strtotime($entry['review'])) }}</time>
                                    @else
                                        <span class="text-muted">No review recorded</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    <tr data-department-empty @if($entries->isNotEmpty()) hidden @endif>
                        <td colspan="{{ $title === 'Departments' ? ($hasSignificance ? 5 : 4) : ($hasMetrics ? 3 : 1) }}" class="text-center">No {{ strtolower($title) }} match this view.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="assessment-results-bar assessment-page-footer" data-directory-pagination hidden>
            <span data-directory-range role="status"></span>
            <nav class="pagination module-pagination" aria-label="Table pages">
                <button type="button" class="page-link" data-directory-previous>Previous</button>
                <span class="module-page-position" data-directory-page></span>
                <button type="button" class="page-link" data-directory-next>Next</button>
            </nav>
        </div>
    </div>
    </div>
</div>
<script src="{{ asset('js/assessment-departments.js') }}?v={{ filemtime(public_path('js/assessment-departments.js')) }}" defer></script>
@endsection
