@extends('pages.datatables')
@section('exportadd')
    @if(in_array(request()->query('queue'), \App\Services\CorrectiveWorkQueue::OVERVIEW_GROUPS, true))
        <a href="{{ url('user/corrective/openissue') }}" class="btn btn-outline-primary risk-header-button">Show all my work</a>
    @endif
    <button type="button" class="btn btn-outline-primary risk-header-button register-toolbar-trigger" data-record-table-actions onclick="window.print()">
        <i class="fa fa-print" aria-hidden="true"></i> Print
    </button>
    <div class="dropdown" data-record-table-actions>
        <button type="button" class="btn btn-outline-primary risk-header-button dropdown-toggle register-toolbar-trigger" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-download mr-1" aria-hidden="true"></i>Export <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-right">
            @foreach (['pdf' => 'PDF', 'excel' => 'Excel', 'word' => 'Word'] as $format => $label)
                <a href="{{ route('corrective.exportData', [$format, 'my_open']) }}" class="dropdown-item" data-record-export-table="tabledata">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <a href="{{ url('user/corrective/addcorrective') }}" class="btn btn-primary risk-header-button">
        <i class="fa fa-plus" aria-hidden="true"></i> Add corrective action
    </a>
@endsection
@section('record-workflow-register', 'true')
@section('record-workflow-ai', 'true')
@section('record-workflow-module', 'corrective')
@section('record-workflow-title', 'My work')
@section('content')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/css/responsive.bootstrap.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.js">
    <link rel="stylesheet" href="{{ asset('css/register_filter.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workflow.css') }}">

    <style>
        body {
            overflow-y: auto;
        }

        .status-red {
            color: #af1e1e;
            background-color: #f8d4d4;
            border-color: #fbeaea;
        }

        .status-red-light {
            color: #e27e7e;
            background-color: #f8d4d4;
            border-color: #fbeaea;
        }

        .status-warning {
            color: #af6f1e;
            background-color: #fbdece;
            border-color: #fbf4ea;
        }

        .status-gray {
            color: #737373;
            background-color: #e6e6e6;
            border-color: #fbf4ea;
        }

        .status-blue {
            color: #25499c;
            background-color: #d9e2f6;
            border-color: #d9e2f6;
        }

        .status-success {
            color: #176044;
            background-color: #e0edcf;
            border-color: #bff0dd;
        }

        .status-success-light {
            color: #488a71;
            background-color: #e0edcf;
            border-color: #bff0dd;
        }

        .disabled-link {
            pointer-events: none;
            color: #999 !important;
            text-decoration: none;
        }



        .status {
            display: inline-block;
            padding: 7px 5px 5px 7px;
            font-size: 75%;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .titleheading {
            font-size: 10px !important;
            text-transform: capitalize !important;
            position: sticky !important;
            position: relative !important;
            top: 2px !important;
            font-weight: 600 !important;
        }

        .td-class {
            text-align: center !important;
            font-size: 10px !important;
        }

        .breadcrumb>li+li:before {
            display: none !important;
        }

        .breadcrumb {
            font-size: 15px;
            padding: 0.75rem 1.25rem;
            background: #F6F7F9;
            border-bottom-right-radius: 0;
            border-bottom-left-radius: 0;
        }

        .breadcrumb li:first-child {
            font-size: 1rem;
            text-transform: uppercase;
        }

        .breadcrumb li:last-child {
            font-size: 1rem;
            color: gray;
        }

        .badge-class {
            display: inline-block;
            padding: 7px 5px 5px 7px;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .scrollable{
            height:100%;
            overflow-x: scroll;
            overflow-y: scroll;
        }

    </style>


    <?php
    $issues=$issues1=$issues3=[];
    ?>
    <input type="hidden" value="a3" id="tabselected">
    <!--Start of Change Log  -->
    <!-- Page Content -->
    <div class="tab-pane active" id="My_open" role="tabpanel">
        <div class="content" style="width:100%">

            <!-- Dynamic Table Full -->
            <div class="block block-rounded">

                <div class="block-content block-content-full">

                    <!--shift header to white background-->
                    <div class="scrollable" id="content">

                        <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                        <table class="table table-bordered table-striped table-vcenter js-dataTable-full record-register-table" id="tabledata" data-order="[]">
                            <thead>
                                <tr>
                                    <th scope="col" data-orderable="false" data-record-serial data-searchable="false">No.</th>
                                    <th scope="col" class="corrective-work-reference" data-orderable="false">ID</th>
                                    <th scope="col" class="corrective-work-title" data-orderable="false">Title</th>
                                    @foreach([
                                        3 => ['Category', $allcategoriesname],
                                        4 => ['Type', $alltypenames],
                                        5 => ['Department', $alldeptnames],
                                        6 => ['Correction due date', $years],
                                        7 => ['Process stage', $allpstages],
                                    ] as $column => [$label, $options])
                                        <th scope="col" data-orderable="false" @if($column === 7) class="corrective-work-stage" @endif>
                                            <select class="headingselect" data-work-queue-column="{{ $column }}" aria-label="Filter by {{ strtolower($label) }}">
                                                <option value="">{{ $label }}</option>
                                                @foreach(array_filter((array) $options) as $option)
                                                    <option value="{{ $option }}">{{ $column === 7 ? \App\Helpers\CorrectiveStageLabel::for($option) : $option }}</option>
                                                @endforeach
                                            </select>
                                        </th>
                                    @endforeach
                                    <th scope="col" class="corrective-work-progress" data-orderable="false">Action progress</th>
                                    <th scope="col" class="corrective-work-action-column" data-orderable="false">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no=0;?>
                                @foreach ($issues2 as $issue)
                                @php
                                    $dept = optional($issue->correctionDept)->departmentname;
                                    $cat = optional($issue->cat)->categoryname ?: (is_numeric($issue->category) ? '' : $issue->category);
                                    $workflowActions = $workflowActionsById[$issue->id] ?? [];
                                    $due = $issue->correction_target_date && $issue->correction_target_date !== '0000-00-00'
                                        ? strtotime($issue->correction_target_date) : false;
                                @endphp
                                <tr data-record-id="{{ $issue->id }}">
                                    <td class="text-center " style="font-size:10px;">{{ $no=$no+1}}</td>
                                    <td data-search="{{ $issue->issueid }} {{ $issue->legacy_reference ?? '' }}" class="corrective-work-reference">
                                        @include('shared.record-reference', ['reference' => $issue->issueid, 'legacyReference' => $issue->legacy_reference ?? null, 'referenceUrl' => route('corrective.detail', $issue->id)])
                                    </td>
                                    <td class="corrective-work-title">
                                        <a href="{{ route('corrective.detail', $issue->id) }}">{{$issue->title}}</a>
                                    </td>
                                    <td>{{ $cat ?: '—' }}</td>
                                    <td class="text-center" style="font-size:12px;">
                                        @if($issue->type=='' || $issue->type=='-')
                                        <span class="status status-blue">-</span>
                                        @elseif($issue->typ)
                                        @include('user.corrective._type-chip', ['correctiveType' => $issue->typ])
                                        @else
                                        <span class="status status-blue"></span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $dept ?: '—' }}
                                    </td>

                                    <td>
                                        @if($due !== false)
                                            <time class="record-date" datetime="{{ date('Y-m-d', $due) }}">{{ date('d M Y', $due) }}</time>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="corrective-stage-cell">
                                        @include('user.corrective._detail-stage', ['corrective' => $issue])
                                    </td>
                                    <td>
                                        @include('shared.module-progress', ['percent' => $issue->average_percent ?? 0, 'label' => 'Action progress'])
                                    </td>

                                    <td class="corrective-work-action-column register-row-actions">
                                        <div class="module-row-action-group">
                                            <div class="dropdown corrective-work-menu">
                                                <button type="button" class="btn register-action-menu" data-toggle="dropdown" data-display="static"
                                                        id="corrective-work-actions-{{ $issue->id }}"
                                                        aria-label="Actions for {{ $issue->issueid }}" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="corrective-work-actions-{{ $issue->id }}">
                                                    @include('user.record-workflow.action-links', ['workflowActionClass' => 'dropdown-item'])
                                                    @if(empty($workflowActions))
                                                        <a class="dropdown-item" href="{{ route('corrective.detail', $issue->id) }}">View record</a>
                                                    @endif
                                                </div>
                                            </div>
                                            <a aria-label="Quick view for {{ $issue->issueid }}" href="{{ route('corrective.detail', $issue->id) }}"
                                               class="btn btn-view-detail viewDetails register-view-button" data-route="{{ $issue->id }}">
                                                <i class="far fa-eye" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="corrective-area"></div>
            <div id="view-detail"></div>
        </div>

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
                                    <a class="block block-rounded block-link-shadow bg-body" href="/user/corrective/corrissues">
                                        <div class="block-content text-center" style="height:130px">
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
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/closedissue">
                                        <div class="block-content text-center" style="height:130px">
                                            <i class="fas fa-check-square fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Closed Issues
                                            </p>
                                        </div>
                                    </a>
                                    <!-- END Sales -->
                                </div>
                                <div class="col-6">
                                    <!-- Sales -->
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/openissue">
                                        <div class="block-content text-center" style="height:130px">
                                            <i class="fas fa-clone fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                My Open Issues
                                            </p>
                                        </div>
                                    </a>
                                    <!-- END Sales -->
                                </div>
                                <div class="col-6">

                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/corrective/analysis'>
                                        <div class="block-content text-center" style="height:130px">
                                            <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Analysis
                                            </p>
                                        </div>
                                    </a>

                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- END Apps Modal -->
    </div>
@endsection

@section('js_after')
    @parent
    <script>
            $('#tabledata thead').on('change', '[data-work-queue-column]', function () {
                const table = $('#tabledata').DataTable();
                const index = Number(this.dataset.workQueueColumn);
                const exact = index !== 6 && this.value !== '';
                const value = index === 7 && this.value ? this.selectedOptions[0].text : this.value;
                const term = exact ? '^' + $.fn.dataTable.util.escapeRegex(value) + '$' : value;
                table.column(index).search(term, exact, false).draw();
            });
    </script>

        <script>
            $('body').on('click', '.view-moc-detail', function () {
                const id = $(this).attr('data-route');
                $.ajax({
                    url : window.location.origin+`/user/context/changelog/${id}/show`,
                    type: 'GET',
                    success: function (data) {
                        if (data.success) {
                            $('#view-detail').html(data.view)
                            const modalEle = $(`#viewModal${data.id}`);
                            modalEle.modal('show');
                        } else {
                            alert('Data is not found')
                        }
                    },
                    error: function () {
                        alert('Handle error');
                    }
                })
            });
        </script>
        <script>
            $('body').on('click', '.btn-view-detail', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
                const id = $(this).attr('data-route');
                $.ajax({
                    url : window.location.protocol + "//" + window.location.host+`/user/corrective/corrissues/${id}/show`,
                    type: 'GET',
                    success: function (data) {
                        if (data.success) {
                            $('.corrective-area').html(data.view)
                            const modalEle = $(`#viewModal${data.id}`);
                            modalEle.modal('show');
                        } else {
                            alert('Data is not found')
                        }
                    },
                    error: function () {
                        alert('Handle error');
                    }
                })
            });
        </script>
@endsection
