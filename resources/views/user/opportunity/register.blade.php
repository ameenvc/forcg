@extends('pages.datatables')
@section('exportadd')
    <a href="{{ route('opportunity.addopp') }}" class="btn btn-primary register-add risk-header-button">
        <i class="fa fa-plus mr-2" aria-hidden="true"></i>Add opportunity
    </a>
@endsection
@section('record-workflow-module', 'opportunity')
@section('record-workflow-title', request()->routeIs('opportunity.mywork') ? 'My opportunity work' : 'Opportunity register')
@section('record-workflow-register', 'true')
@section('record-workflow-ai', 'true')
@section('content')
<div class="record-table-actions" data-opportunity-bulk-actions hidden>
@if(Gate::allows('edit-opportunity') || Gate::allows('edit-all'))
<div class="input-group input-group-sm">
    <button type="button" class="btn btn-outline-primary" id="edit" aria-label="Edit selected opportunities" title="Edit selected opportunities">
        <i class="fa fa-1x fa-edit" style="color:grey;"></i>
    </button>
</div>
@endif
@if(Gate::allows('delete-opportunity') || Gate::allows('delete-all'))
<div class="input-group input-group-sm">
    <button type="button" class="btn btn-outline-danger" id="del" aria-label="Delete selected opportunities" title="Delete selected opportunities">
        <i class="fas fa-1x fa-trash" style="color:red;"></i>
    </button>
</div>
@endif
</div>
@include('user.opportunity._register-tools', ['opportunityTableId' => 'tabledata'])
<input type="hidden" value="a1" id="tabselected">
<div class="content opportunity-register">
    @if(Session::has('errmsg'))
        <div class="alert alert-danger">
            <a class="close" data-dismiss="alert">×</a>
            {!!Session::get('errmsg')!!}
        </div>
    @endif
    @if(Session::has('msg'))
    <div class="alert alert-primary">
        <a class="close" data-dismiss="alert">×</a>
        {!!Session::get('msg')!!}
    </div>
    @endif

    @php
        $workloadLabels = ['open' => 'Open opportunities', 'due_today' => 'Opportunities due today', 'overdue' => 'Overdue opportunities', 'management_decision' => 'Overdue high-impact opportunities', 'due_soon' => 'Opportunities due within seven days'];
        $workloadLabel = request()->routeIs('opportunity.mywork', 'opportunity.oppindex') && !request()->route('type') && is_string(request('workload'))
            ? ($workloadLabels[request('workload')] ?? null) : null;
    @endphp
    @if($workloadLabel)
        <div class="alert alert-info d-flex flex-wrap justify-content-between" role="status">
            <strong>{{ $workloadLabel }}</strong>
            <a href="{{ route(request()->routeIs('opportunity.mywork') ? 'opportunity.mywork' : 'opportunity.oppindex') }}">Clear workload filter</a>
        </div>
    @endif

    <div class="block block-rounded opportunity-results">
        <div class="block-content block-content-full">
            <div class="table-responsive opportunity-table-scroll" id="content">
                <table class="table table-vcenter js-dataTable-full record-register-table" id="tabledata" data-opportunity-register>
                    <thead>
                        <tr>
                            <th data-orderable="false"><span class="sr-only">Select record</span></th>
                            <th data-orderable="false" data-visible="false" data-searchable="false">S.No</th>
                            <th class="d-none" data-orderable="false">Record ID</th>
                            <th class="opportunity-reference">Reference</th>
                            <th class="opportunity-name">Opportunity</th>
                            @include('user.opportunity._column-filter', ['label' => 'Department', 'values' => $alldeptnames, 'column' => 5, 'tagged' => true])
                            @include('user.opportunity._column-filter', ['label' => 'Responsible person', 'values' => $allusernames, 'column' => 6, 'tagged' => true])
                            @include('user.opportunity._column-filter', ['label' => 'Positive impact', 'values' => $allimpactstages, 'column' => 7, 'tagged' => false])
                            @include('user.opportunity._column-filter', ['label' => 'Process stage', 'values' => $allpstages, 'column' => 8, 'tagged' => true])
                            @include('user.opportunity._column-filter', ['label' => 'Target date', 'values' => $years, 'column' => 9, 'tagged' => false, 'dateColumn' => true])
                            <th data-orderable="false" data-opportunity-toggle-column="Action progress">Action progress</th>
                            @include('user.opportunity._column-filter', ['label' => 'Type', 'values' => $alltypenames, 'column' => 11, 'tagged' => true])
                            <th class="opportunity-date" data-opportunity-toggle-column="Added date">Added date</th>
                            <th data-orderable="false" class="opportunity-row-control">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data as $value)
                        @php $rr=$value->id;
                            $dept = optional($value->dept)->departmentname;
                            $target = $value->tardate && $value->tardate !== '0000-00-00' ? strtotime($value->tardate) : false;
                            $added = strtotime((string) $value->createdat);
					    @endphp
                        <tr data-record-id="{{ $value->id }}">
                            <td><input class="checkbox" type="checkbox" id="{{ $value->id}}" name="id[]" aria-label="Select {{ $value->dep_id }}"></td>
                            <td data-opportunity-row-number>{{ $loop->iteration }}</td>
                            <td class="d-none">{{ $value->id }}</td>
                            <td data-search="{{ $value->dep_id }} {{ $value->legacy_reference ?? '' }}" class="opportunity-reference">
                                @include('shared.record-reference', ['reference' => $value->dep_id, 'legacyReference' => $value->legacy_reference ?? null, 'referenceUrl' => route('opportunity.detail', $value->id)])
                            </td>
                            <td class="opportunity-name">
                                <a href="{{ route('opportunity.detail', $value->id) }}">{{$value->oppname}}</a>
                            </td>
                            <td>
                                {{ $dept ?: '—' }}
                                <div hidden>{{ 'd_'.$dept.'_s'}}</div>
                            </td>
                            <td>
                                {{ optional($value->byresponsibility)->name ?: '—' }}
                                <div hidden>{{$value->byresponsibility ? 'd_'.$value->byresponsibility->name.'_s' : ''}}</div>
                            </td>
                            <td>@include('user.opportunity._badge', ['text' => $value->impact])</td>
                            <td class="opportunity-stage">
                                @include('user.opportunity._badge', ['text' => $value->status])
                                <div hidden>{{ 'd_'.$value->status.'_s' }}</div>
                            </td>
                            <td class="opportunity-date" data-order="{{ $target ?: 0 }}">
                                @if($target)
                                    <time datetime="{{ date('Y-m-d', $target) }}">{{ date('d M Y', $target) }}</time>
                                @else
                                    —
                                @endif
                            </td>
                            <td>@include('user.opportunity._progress', ['actionStatus' => $value->actionstatus])</td>
                            <td>
                                @php($types = collect($value->type_relation)->pluck('name'))
                                @foreach ($types as $type)
                                    <span hidden>{{ 'd_'.$type.'_s' }}</span>
                                @endforeach
                                {{ $types->implode(', ') ?: '—' }}
                            </td>
                            <td class="opportunity-date" data-order="{{ $added ?: 0 }}">{{ $added ? date('d M Y', $added) : '—' }}</td>
                            <td class="register-row-actions">
                                <div class="module-row-action-group">
                                    <div class="dropdown">
                                        <a href="#" class="btn btn-sm btn-alt-primary register-action-menu" data-toggle="dropdown" data-display="static" data-boundary="viewport" title="Actions" aria-label="Actions for {{ $value->dep_id }}" aria-expanded="false" id="drop{{$value->id}}">
                                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="drop{{ $value->id }}" id="dropdownMenu{{ $value->id }}">
                                            @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->opportunity($value, Auth::user(), collect($opportunityapprovers)->contains('email', Auth::user()->email), collect($closurervrs)->contains(Auth::user()->email)), 'workflowActionClass' => 'dropdown-item'])
                                            @if(Gate::allows('opportunity-responsibility-change'))
                                            <a href="{{ route('opportunity.changeoppresponsibility', ["id" => $rr])}}" class="dropdown-item">Responsibility change</a>
                                            @endif

                                        </div>
                                    </div>
                                    @include('user.opportunity._preview-button', ['opportunity' => $value])
                                </div>
                            </td>


                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>

    </div>
    <!-- END Dynamic Table Full -->
<div data-opportunity-preview></div>
</div>



<script>
    var route_opportunity_oppindex = "{{ route('opportunity.oppindex') }}";


</script>
@include('user.opportunity._register-assets')
<script defer src="{{ asset('js/opportunity/opportunity_script.js') }}"></script>
<div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-themed block-transparent mb-0">
                <div class="block-header bg-primary-dark">
                    <h3 class="block-title">Options</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-dismiss="modal" aria-label="Close">
                            <i class="si si-close"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content block-content-full">
                    <div class="row gutters-tiny">

                        <div class="col-6">
                            <!-- Products -->
                            <a class="block block-rounded block-link-shadow bg-body" href="{{ route('opportunity.oppindex') }}">
                                <div class="block-content text-center">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Register
                                    </p>
                                </div>
                            </a>
                            <!-- END Products -->
                        </div>
                        <div class="col-6">
                            <!-- Sales -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/opportunity/accomplished">
                                <div class="block-content text-center">
                                    <i class="fas fa-check-circle fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Accomplished
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>

                        <div class="col-6">
                            <!-- Payments -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/opportunity/analysis'>
                                <div class="block-content text-center">
                                    <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Analysis
                                    </p>
                                </div>
                            </a>
                            <!-- END Payments -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- END Apps Modal -->
@endsection