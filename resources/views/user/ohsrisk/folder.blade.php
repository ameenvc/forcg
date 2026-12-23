@extends('layouts.backend')

@section('content')
<div class="content assessment-results risk-module-page" data-department-directory>
    <div class="assessment-connected-panel">
@include('user.assessment.header', [
    'assessmentModule' => 'Health & Safety Risk',
    'assessmentTitle' => 'Department risk overview',
    'assessmentIcon' => 'list',
    'assessmentActive' => 'departments',
    'assessmentCreate' => route('addohsrisk', ['type' => $type]),
])

    <div class="block block-rounded assessment-results-card">
        <div class="assessment-filters assessment-directory-toolbar risk-module-form">
            <div data-directory-filters hidden>
                <label class="register-search">
                    @include('user.audit.shared.icon', ['auditIcon' => 'search'])
                    <span class="sr-only">Search departments</span>
                    <input class="form-control" type="search" id="department-search" autocomplete="off" placeholder="Search departments…">
                </label>
            </div>
            <span data-department-count role="status">{{ $departments->count() }} departments</span>
            <div data-directory-sort hidden>
                <label for="department-sort">Sort by</label>
                <select class="form-control" id="department-sort">
                    <option value="attention">Needs attention</option>
                    <option value="name">Name (A–Z)</option>
                    <option value="count">Most locations</option>
                    <option value="review">Most recently reviewed</option>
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
                        <span data-directory-show-label>Department</span>
                        <select class="assessment-column-filter" id="department-filter" aria-label="Show departments" hidden>
                            <option value="all">Department · All</option>
                            @foreach($departments->sortBy('departmentname', SORT_NATURAL | SORT_FLAG_CASE) as $department)
                                <option value="name:{{ $department->departmentname }}">{{ $department->departmentname }}</option>
                            @endforeach
                        </select>
                    </th>
                    <th scope="col">@include('user.assessment.directory-filter',['label'=>'Locations', 'metric'=>'count'])</th>
                    <th scope="col">@include('user.assessment.directory-filter',['label'=>'Assessments', 'metric'=>'assessments'])</th>
                    <th scope="col">@include('user.assessment.directory-filter',['label'=>'High residual', 'metric'=>'high'])</th>
                    <th scope="col">@include('user.assessment.directory-filter',['label'=>'Medium residual', 'metric'=>'medium'])</th>
                    <th scope="col">@include('user.assessment.directory-filter',['label'=>'Low residual', 'metric'=>'low'])</th>
                    <th scope="col">@include('user.assessment.directory-filter',['label'=>'Pending review', 'metric'=>'pending'])</th>
                    <th scope="col">Overdue actions</th>
                    <th scope="col">@include('user.assessment.directory-filter',['label'=>'Last review', 'metric'=>'review', 'present'=>'Review recorded', 'absent'=>'No review recorded'])</th>
                </tr></thead>
                <tbody>
                    @foreach($departments->sortBy('departmentname', SORT_NATURAL | SORT_FLAG_CASE) as $department)
                        <tr data-department-row data-count="{{ $department->location_count }}" data-review="{{ $department->last_review }}"
                            data-assessments="{{ $department->assessment_count }}" data-pending="{{ $department->pending_count }}"
                            @foreach(['high', 'medium', 'low'] as $band)
                                data-{{ $band }}="{{ $department->residual_counts->{$band.'_count'} ?? 0 }}"
                            @endforeach>
                            <th scope="row">
                                <a href="{{ url('user/ohsrisk/masterlist').'?'.http_build_query(['department' => $department->id]) }}">{{ $department->departmentname }}</a>
                                @if(!$type && $department->has_divisions)
                                    <a class="assessment-directory-secondary ml-2" href="{{ url('user/ohsrisk/divisionsubfolder/'.rawurlencode($department->departmentname).'/subdivisional') }}">
                                        Divisions and subdivisions
                                    </a>
                                @endif
                            </th>
                            <td>
                                @if($department->location_count)
                                    <a href="{{ url('/user/ohsrisk/'.$department->browse_path.'/'.rawurlencode($department->departmentname).($type ? '/'.rawurlencode($type) : '')) }}" aria-label="Browse {{ $department->location_count }} locations in {{ $department->departmentname }}">{{ $department->location_count }}</a>
                                @else
                                    0
                                @endif
                            </td>
                            <td><a href="{{ url('user/ohsrisk/masterlist').'?'.http_build_query(['department' => $department->id]) }}" aria-label="{{ $department->assessment_count }} assessments in {{ $department->departmentname }}">{{ $department->assessment_count }}</a></td>
                            @foreach(['high', 'medium', 'low'] as $band)
                                <td><span class="assessment-rating assessment-rating-{{ $band }}">{{ $department->residual_counts->{$band.'_count'} ?? 0 }}</span></td>
                            @endforeach
                            <td>
                                @if($department->pending_count)
                                    <a href="{{ url('user/ohsrisk/masterlist').'?'.http_build_query(['department' => $department->id, 'status' => 'Review Pending']) }}" aria-label="{{ $department->pending_count }} assessments pending review in {{ $department->departmentname }}">{{ $department->pending_count }}</a>
                                @else
                                    0
                                @endif
                            </td>
                            <td class="text-muted">Not tracked</td>
                            <td>
                                @if($department->last_review)
                                    <time datetime="{{ $department->last_review }}">{{ date('d M Y', strtotime($department->last_review)) }}</time>
                                @else
                                    <span class="text-muted">No review recorded</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr data-department-empty @if($departments->isNotEmpty()) hidden @endif>
                        <td colspan="9" class="text-center">No departments match this view.</td>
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
