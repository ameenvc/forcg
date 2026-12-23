@extends('pages.datatables')
@section('exportadd')
    <a href="{{ route('opportunity.addopp') }}" class="btn btn-primary register-add risk-header-button">
        <i class="fa fa-plus mr-2" aria-hidden="true"></i>Add opportunity
    </a>
@endsection
@section('record-workflow-module', 'opportunity')
@section('record-workflow-title', 'Closed opportunities')
@section('record-workflow-register', 'true')
@section('record-workflow-ai', 'true')
@section('content')
@include('user.opportunity._register-tools', ['opportunityTableId' => 'opportunity-closed-register'])
<input type="hidden" value="a2" id="tabselected">
    <div class="content opportunity-register">
        <div class="block block-rounded opportunity-results">
            <div class="block-content block-content-full">
                <div class="table-responsive opportunity-table-scroll">
                    <table class="table table-vcenter js-dataTable-full record-register-table" id="opportunity-closed-register" data-opportunity-register>
                        <thead>
                            <tr>
                                <th data-orderable="false" data-visible="false" data-searchable="false">S.No</th>
                                <th class="opportunity-reference">Reference</th>
                                <th class="opportunity-name">Opportunity</th>
                                <th data-opportunity-toggle-column="Department">Department</th>
                                <th data-opportunity-toggle-column="Positive impact">Positive impact</th>
                                <th data-opportunity-toggle-column="Process stage">Process stage</th>
                                <th class="opportunity-date" data-opportunity-toggle-column="Target date">Target date</th>
                                <th data-orderable="false" data-opportunity-toggle-column="Action progress">Action progress</th>
                                <th data-opportunity-toggle-column="Type">Type</th>
                                <th class="opportunity-date" data-opportunity-toggle-column="Added date">Added date</th>
                                <th data-orderable="false" class="opportunity-row-control">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data1 as $value)
                                @php
                                    $target = $value->tardate && $value->tardate !== '0000-00-00' ? strtotime($value->tardate) : false;
                                    $added = strtotime((string) $value->createdat);
                                @endphp
                                <tr data-record-id="{{ $value->id }}">
                                    <td data-opportunity-row-number>{{ $loop->iteration }}</td>
                                    <td data-search="{{ $value->dep_id }} {{ $value->legacy_reference ?? '' }}" class="opportunity-reference">@include('shared.record-reference', ['reference' => $value->dep_id, 'legacyReference' => $value->legacy_reference ?? null, 'referenceUrl' => route('opportunity.detail', $value->id)])</td>
                                    <td class="opportunity-name"><a href="{{ route('opportunity.detail', $value->id) }}">{{ $value->oppname }}</a></td>
                                    <td>{{ optional($value->dept)->departmentname ?: '—' }}</td>
                                    <td>@include('user.opportunity._badge', ['text' => $value->impact])</td>
                                    <td class="opportunity-stage">@include('user.opportunity._badge', ['text' => $value->status])</td>
                                    <td class="opportunity-date" data-order="{{ $target ?: 0 }}">{{ $target ? date('d M Y', $target) : '—' }}</td>
                                    <td>@include('user.opportunity._progress', ['actionStatus' => $value->actionstatus])</td>
                                    <td>{{ collect($value->type_relation)->pluck('name')->implode(', ') ?: '—' }}</td>
                                    <td class="opportunity-date" data-order="{{ $added ?: 0 }}">{{ $added ? date('d M Y', $added) : '—' }}</td>
                                    <td>@include('user.opportunity._preview-button', ['opportunity' => $value])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div data-opportunity-preview></div>
    </div>
    @include('user.opportunity._register-assets')

            <!-- Apps Modal -->
            <!-- Opens from the modal toggle button in the header -->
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
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/{{ route('opportunity.oppaccomplished') }}">
                                            <div class="block-content text-center">
                                                <i class="fas fa-check-circle fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Accomplished
                                                </p>
                                            </div>
                                        </a>
                                         </div>

                                    <div class="col-6">
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href='{{ route('opportunity.oppanalysis') }}'>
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
             @include('exporting.foropportunity')




@endsection


