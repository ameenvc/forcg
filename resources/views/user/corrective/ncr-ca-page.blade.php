@extends('pages.datatables')
@section('exportadd')
<div class="dropdown" data-record-table-actions>
    <button type="button" class="btn btn-outline-primary risk-header-button dropdown-toggle register-toolbar-trigger" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <i class="fa fa-download mr-1" aria-hidden="true"></i>Export <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-right">
        @foreach(['pdf' => 'PDF document', 'excel' => 'Excel workbook', 'word' => 'Word document'] as $format => $label)
            <a href="{{ route('corrective.exportData', $format) }}" class="dropdown-item export-link">{{ $label }}</a>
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
@php($showClosed = request()->query('view') === 'closed')
@section('record-workflow-title', $showClosed ? 'Closed corrective actions' : 'NCR & CA register')
@section('content')
    <link rel="stylesheet" href="{{ versionedCache('css/register_filter.css') }}">
    <link rel="stylesheet" href="{{ versionedCache('css/workflow.css') }}">
    <link rel="stylesheet" href="{{ versionedCache('css/user/corrective/ncr-ca-style.css') }}">
    <script>
        window.exportFilters = {
            open: {},
            my_open: {},
            closed: {}
        };
    </script>
    <input type="hidden" value="{{ $showClosed ? 'a4' : 'a2' }}" id="tabselected">
    <div class="alert alert-danger" id="columnremovaldanger" style="display:none;font-size:12px;">
        Internal server error, Unable to process request
    </div>
    <div class="alert alert-danger" id="columnremovaldangernotremoved" style="display:none"></div>
    <!-- Page Content -->
    <div class="content" style="width:100%;">
        @if(Session::has('msg'))
            <div class="alert alert-warning flash-message alert-dismissible" style="font-size:14px; position: relative;">
                <a class="close" data-dismiss="alert" style="position: absolute;right: 10px;color:#0a0a0a;cursor: pointer;">×</a>
                {{ Session::get('msg') }}
            </div>
        @endif
        @if (Session::has('successMsg'))
            <div class="alert alert-success flash-message alert-dismissible" style="font-size:14px; position: relative;">
                <a class="close" data-dismiss="alert" style="position: absolute;right: 10px;color:#0a0a0a;cursor: pointer;">×</a>
                {{ Session::get('successMsg') }}
            </div>
        @endif
        @if (Session::has('dangerMsg'))
            <div class="alert alert-danger flash-message alert-dismissible" style="font-size:14px; position: relative;">
                <a class="close" data-dismiss="alert" style="position: absolute;right: 10px;color:#0a0a0a;cursor: pointer;">×</a>
                {{ Session::get('dangerMsg') }}
            </div>
        @endif
        @if (Session::has('infoMsg'))
            <div class="alert alert-primary flash-message alert-dismissible" style="font-size:14px; position: relative;">
                <a class="close" data-dismiss="alert" style="position: absolute;right: 10px;color:#0a0a0a;cursor: pointer;">×</a>
                {{ Session::get('infoMsg') }}
            </div>
        @endif
        <div class="block block-rounded">
            <!-- Dynamic Table Full -->
            <div class="block-content block-content-full">
                <div class="record-register-tabbar justify-content-end">
                    <div class="record-register-tools" data-record-table-tools>
                        @if(auth('admin')->check() || Gate::any(['delete-corrective', 'delete-all']))
                            <button type="button" class="btn btn-outline-danger risk-header-button" id="del" data-delete-url="{{ route('corrective.delete-selected') }}" hidden>
                                <i class="fa fa-trash mr-1" aria-hidden="true"></i>Delete selected
                            </button>
                        @endif
            <div class="dropdown">
                            <button type="button" class="btn btn-outline-primary risk-header-button btn-configure-table register-toolbar-trigger"
                                    id="corrective-register-columns" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                Columns <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right font-size-sm record-register-menu" aria-labelledby="corrective-register-columns" id="dropdownMenu">
                                <fieldset class="px-2 mb-2">
                                    <legend class="px-2 mb-1 font-size-sm">Category</legend>
                                    @foreach(['product' => 'Product NCR', 'process' => 'Process NCR', 'vendor' => 'Vendor NCR'] as $category => $label)
                                        <label class="dropdown-item d-flex align-items-center gap-2 rounded px-2 py-2 mb-0">
                                            <input type="radio" name="filter" value="{{ $category }}" class="filter-radio mr-2"
                                                   @if(($lastSelectedCategory ?? null) === $category) checked @endif>
                                            {{ $label }}
                                        </label>
                                    @endforeach
                                    <a href="{{ route('corrective.category.clear.filter') }}" class="dropdown-item d-none" id="clearFilterBtn">Clear category filter</a>
                                </fieldset>
                                <div class="dropdown-divider"></div>
                                <div class="product-ncr-section {{ (isset($lastSelectedCategory) && $lastSelectedCategory=='product') ? '' : 'd-none' }}">
                                    @foreach($productColumnsDetails['open']['columns'] as $column)
                                        <a data-column-activate href="{{ route('corrective.category.table.column.activation',['id'=>$column->id]) }}" class="dropdown-item text-dark" style="font-size:14px;">
                                            <i class="si si-plus" style="font-size:12px;"></i>&nbsp;{{ucfirst($column->display_label)}}
                                        </a>
                                    @endforeach
                                    <hr style="margin-top:-1px;margin-bottom:-1px;">
                                </div>
                                <div class="process-ncr-section {{ (isset($lastSelectedCategory) && $lastSelectedCategory=='process') ? '' : 'd-none' }}">
                                    @foreach($processColumnsDetails['open']['columns'] as $column)
                                        <a data-column-activate href="{{ route('corrective.category.table.column.activation',['id'=>$column->id]) }}" class="dropdown-item text-dark" style="font-size:14px;">
                                            <i class="si si-plus" style="font-size:12px;"></i>&nbsp;{{ucfirst($column->display_label)}}
                                        </a>
                                    @endforeach
                                    <hr style="margin-top:-1px;margin-bottom:-1px;">
                                </div>
                                <div class="vendor-ncr-section {{ (isset($lastSelectedCategory) && $lastSelectedCategory=='vendor') ? '' : 'd-none' }}">
                                    @foreach($vendorColumnsDetails['open']['columns'] as $column)
                                        <a data-column-activate href="{{ route('corrective.category.table.column.activation',['id'=>$column->id]) }}" class="dropdown-item text-dark" style="font-size:14px;">
                                            <i class="si si-plus" style="font-size:12px;"></i>&nbsp;{{ucfirst($column->display_label)}}
                                        </a>
                                    @endforeach
                                    <hr style="margin-top:-1px;margin-bottom:-1px;">
                                </div>
                                <div class="open_corrective_export">
                                    @foreach($tableDetails['open']['columns_non_active'] as $value)
                                        <a data-column-activate href="{{ route('corrective.register.table.column.activation',['id'=>$value->id]) }}" class="dropdown-item text-dark" style="font-size:14px;"
                                            id="table_column_value"><i class="si si-plus" style="font-size:12px;"></i>&nbsp;{{ucfirst($value->column_name)}}</a>
                                    @endforeach
                                    @if($tableDetails['open']['columns_names_enabled_by_user']>0)
                                        <a href="{{ route('corrective.register.table.column.defaultview') }}" class="btn btn-sm btn-alt-primary" style="font-size:12px;margin-top:10px;margin-left:25px;margin-bottom:10px;">
                                            Reset to default table
                                        </a>
                                    @endif
                                </div>
                                <div class="my_corrective_export d-none">
                                    @foreach($tableDetails['my_open']['columns_non_active'] as $value)
                                    <a data-column-activate href="{{ route('corrective.myopen.table.column.activation',['id'=>$value->id]) }}" class="dropdown-item text-dark" style="font-size:14px;"
                                        id="table_column_value"><i class="si si-plus" style="font-size:12px;"></i>&nbsp;{{ucfirst($value->column_name)}}</a>
                                    @endforeach
                                    @if($tableDetails['my_open']['columns_names_enabled_by_user']>0)
                                        <a href="{{ route('corrective.myopen.table.column.defaultview') }}" class="btn btn-sm btn-alt-primary" style="font-size:12px;margin-top:10px;margin-left:25px;margin-bottom:10px;">
                                            Reset to default table
                                        </a>
                                    @endif
                                </div>
                                <div class="closed_corrective_export d-none">
                                    @foreach($tableDetails['closed']['columns_non_active'] as $value)
                                        <a data-column-activate href="{{ route('corrective.closed.table.column.activation',['id'=>$value->id]) }}" class="dropdown-item text-dark" style="font-size:14px;"
                                            id="table_column_value"><i class="si si-plus" style="font-size:12px;"></i>&nbsp;{{ucfirst($value->column_name)}}</a>
                                    @endforeach
                                    @if($tableDetails['closed']['columns_names_enabled_by_user']>0)
                                        <a href="{{ route('corrective.closed.table.column.defaultview') }}" class="btn btn-sm btn-alt-primary" style="font-size:12px;margin-top:10px;margin-left:25px;margin-bottom:10px;">
                                            Reset to default table
                                        </a>
                                    @endif
                                </div>

                            </div>
            </div>
        </div>
                </div>
                <div id="content" class="tab-content record-register-tabs">
                    <div class="tab-pane {{ !$showClosed ? 'active' : '' }} table-responsive" id="tab-1" role="tabpanel">
                        {!!$open!!}
                    </div>
                    <div class="tab-pane table-responsive" id="tab-2" role="tabpanel">
                        {!!$myopen!!}
                    </div>
                    <div class="tab-pane {{ $showClosed ? 'active' : '' }} table-responsive table-responsive-3" id="tab-3" role="tabpanel">
                        {!!$closed!!}
                    </div>
                </div>
            </div>
            <!-- END Dynamic Table Full -->
        </div>
        <!-- END Page Content -->
    </div>
    <!-- END Page Content -->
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
    <div class="corrective-area"></div>
    <div id="view-detail"></div>
    <!-- Column Header Dropdown Menu  starts-->
    <div id="dropdownMenucol">
        <form id="remove_column_ajax" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="remove_column_id" id="remove_column_id"/>
            <input type="hidden" name="remove_column_url" id="remove_column_url"/>
            <button type="submit" class="btn btn-sm btn-danger" style="font-size:10px;">
                <i class="fa fa-fw fa-times"></i> Remove field
            </button>
        </form>
    </div>
    <!-- Ends Column Header Dropdown Menu-->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="{{ versionedCache('js/corrective/ncr-ca-javascript.js') }}"></script>

    {{-- @section('notification')
    <div class="dropdown d-inline-block ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="page-header-notifications-dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-fw fa-bell"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right p-0 border-0 font-size-sm" aria-labelledby="page-header-notifications-dropdown">
            <div class="p-2 bg-primary-dark text-center rounded-top">
                <h5 class="dropdown-header text-uppercase text-white">Notifications</h5>
            </div>
            <ul class="nav-items mb-0">
                <li>
                    <a class="text-dark media py-2">
                        <div class="mr-2 ml-3">
                            <i class="fa fa-fw fa-check-circle text-success"></i>
                        </div>
                        <div class="media-body pr-2">
                            <div class="font-w600">A new issue raised</div>
                            <span class="font-w500 text-muted">An issue raised in</span>
                        </div>
                    </a>
                </li>
            </ul>

        </div>
    </div>
    @endsection --}}
    <script>
        $(document).ready(function () {
            setTimeout(function () {
                $('.flash-message').fadeOut('slow', function () {
                    $(this).remove();
                });
            }, 5000); // 5000 ms = 5 seconds
        });
    </script>
@endsection
