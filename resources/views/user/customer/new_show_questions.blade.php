@extends('layouts.simple')
@section('content')

<style>
    .accordion-chevron {
        transition: transform 0.2s ease;
    }

    .accordion-chevron.rotated {
        transform: rotate(180deg);
    }

    /* Main page container */
    .content {
        width: 100% !important;
        max-width: 1100px;
        margin: 0 auto;
    }

    /* Customer information fields */
    .sortable-field {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0;
        border: 1px solid #ddd;
        width: 100%;
    }

    .field-group {
        display: grid;
        grid-template-columns: minmax(120px, 1fr) minmax(0, 1fr);
        border-bottom: 1px solid #e1e6e9;
        cursor: move;
        min-width: 0;
    }

    .field-label,
    .field-value {
        min-width: 0;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .field-label {
        background: #EDF1F2;
        padding: 10px;
        font-weight: 500;
    }

    .field-value {
        background: #fff;
        padding: 10px;
    }

    /* Prevent long text/files from breaking the layout */
    .field-value a,
    .field-value span,
    .field-value div {
        max-width: 100%;
        overflow-wrap: anywhere;
    }

    /* Survey table */
    #main_table {
        width: 100% !important;
        min-width: 800px;
    }

    /*
 * Allows the survey table to scroll horizontally
 * instead of breaking the whole page.
 */
    .table-responsive {
        width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        margin-bottom: 0 !important;
        padding-bottom: 0 !important;
    }

    .table-responsive>#main_table {
        margin-bottom: 0 !important;
    }

    #main_table_wrapper {
        height: auto !important;
        min-height: 0 !important;
    }

    #main_table_wrapper .dataTables_scroll {
        height: auto !important;
        min-height: 0 !important;
    }

    #main_table_wrapper .dataTables_scrollBody {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow-y: hidden !important;
    }

    #main_table_wrapper .dataTables_scrollHead,
    #main_table_wrapper .dataTables_scrollFoot {
        height: auto !important;
    }

    /* Radio buttons */
    .bigger-radio {
        transform: scale(1.5);
        margin: 0;
    }

    /* Header */
    .survey-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .survey-header-logo,
    .survey-header-title,
    .survey-header-date {
        min-width: 0;
    }

    .survey-header-logo {
        width: 25%;
    }

    .survey-header-title {
        width: 50%;
        text-align: center;
    }

    .survey-header-date {
        width: 25%;
        text-align: right;
    }

    /* Keep the title from overflowing */
    .survey-title {
        display: inline-block;
        max-width: 100%;
        padding-left: 20px;
        padding-right: 20px;
        white-space: normal;
    }

    /* Score section */
    #show_chart {
        width: 100%;
    }

    /* Modal */
    .modal-dialog {
        max-width: 95%;
        margin: 1.75rem auto;
    }

    .modal-body {
        overflow-x: auto;
    }

    /* Mobile */
    @media (max-width: 767.98px) {

        .content {
            width: 100% !important;
            max-width: 100%;
            padding-left: 10px;
            padding-right: 10px;
        }

        .block-content {
            padding-left: 10px !important;
            padding-right: 10px !important;
        }

        /* Header becomes vertical */
        .survey-header {
            flex-direction: column;
            text-align: center;
            gap: 10px;
        }

        .survey-header-logo,
        .survey-header-title,
        .survey-header-date {
            width: 100%;
            text-align: center;
        }

        .survey-header-logo img {
            width: 70px !important;
            height: 70px !important;
        }

        .survey-header-date {
            order: 3;
        }

        .survey-title {
            font-size: 0.9rem !important;
            padding-left: 10px;
            padding-right: 10px;
        }

        /* Customer fields become one column */
        .sortable-field {
            grid-template-columns: 1fr;
        }

        .field-group {
            grid-template-columns: 40% 60%;
        }

        .field-label,
        .field-value {
            padding: 8px;
            font-size: 12px;
        }

        /* Question table scrolls horizontally */
        .table-responsive {
            margin-left: -10px;
            margin-right: -10px;
            width: calc(100% + 20px);
        }

        #main_table {
            min-width: 800px;
        }

        /* Larger touch target for radio buttons */
        .bigger-radio {
            transform: scale(1.7);
        }

        /* Score area becomes vertical */
        #show_chart {
            display: block !important;
        }

        #show_chart>div {
            width: 100% !important;
            max-width: 100%;
            flex: 0 0 100%;
            margin-bottom: 20px;
        }

        #score_chart {
            max-width: 100%;
        }

        /* Form rows */
        .form-group.row {
            margin-left: 0;
            margin-right: 0;
        }

        .form-group.row>.col {
            width: 100%;
            flex: 0 0 100%;
            margin-bottom: 10px;
        }

        /* Buttons */
        #submit,
        #add_btn {
            width: 100%;
        }

        /* Comment row */
        .comment-row td {
            padding: 8px !important;
        }

        /* Attachment modal */
        .modal-dialog {
            width: 95%;
            max-width: 95%;
            margin: 1rem auto;
        }

        .modal-content {
            width: 100%;
        }

        .modal-body {
            padding: 10px;
        }

        /* Attachment table */
        .modal-body table {
            min-width: 500px;
        }
    }

    /* Very small phones */
    @media (max-width: 480px) {

        .content {
            padding-left: 5px;
            padding-right: 5px;
        }

        .block-content {
            padding-left: 5px !important;
            padding-right: 5px !important;
        }

        .field-group {
            grid-template-columns: 1fr;
        }

        .field-label {
            border-bottom: 1px solid #ddd;
        }

        .field-value {
            min-height: 40px;
        }

        .survey-title {
            font-size: 0.8rem !important;
        }

        .table-responsive {
            margin-left: -5px;
            margin-right: -5px;
            width: calc(100% + 10px);
        }

        #main_table {
            min-width: 750px;
        }

        .alert {
            font-size: 12px;
        }

        textarea,
        input {
            font-size: 13px !important;
        }
    }
</style>
<!doctype html>
<html lang="en">

<head>
    <title></title>
    <link rel="stylesheet" href="{{asset('css/user/customer/show_question.css')}}">
    <link rel="stylesheet" href="{{asset('css/user/vendor/gauge_chart.css')}}">
    <link rel="stylesheet" href="{{asset('js/plugins/flatpickr/flatpickr.min.css')}}">
</head>

<body>

    <p id="lead_to_top"></p>

    <!-- Page Content -->
    <div class="content">
        <!-- Dynamic Table Full -->
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="alert alert-success d-none" id="success_message">
                    <a class="close" data-dismiss="alert" style="cursor:pointer">×</a>
                    Thank you for taking time to complete our customer satisfaction survey. We value your feedback and
                    are committed to providing the best possible experience for our customers.
                </div>

                <!--shift header to white background-->
                {{-- <div class="d-flex justify-content-between"> --}}
                    <div class="survey-header">
                        <div class="survey-header-logo">
                            @if(file_exists(public_path('storage/clientlogos/' . $clientDetails->client_logo)))
                            <img style="width: 5rem; height: 5rem;" id="imgPreview"
                                src="{{ asset('storage/clientlogos/' . $clientDetails->client_logo) }}"
                                alt="CompanyLogo">
                            @else
                            <div style="width: 5rem; height: 5rem;"></div>
                            @endif
                        </div>
                        <div class="survey-header-title">
                            <h5 style="margin: 0 0 10px 0">
                                {{ $clientDetails->company_name }}
                            </h5>

                            <span class="font-weight-bold font-size-h4 bg-purple text-white survey-title">
                                Customer Satisfaction Survey
                            </span>
                        </div>
                        <div class="survey-header-date">
                            <span style="font-size: 0.75rem">
                                Date:
                                <span style="font-weight: 600">
                                    {{ $customerSurveyRegister ? $customerSurveyRegister->created_at->format('d M Y') :
                                    now()->format('d M Y') }}
                                </span>
                            </span>
                        </div>
                        {{-- <div style="width: 50%" class="d-flex flex-column align-items-center justify-content-end">
                            <h5 style="margin: 0 0 10px 0">{{ $clientDetails->company_name }}</h5>
                            <span class="font-weight-bold font-size-h4 bg-purple text-white pr-5 pl-5 m-0">Customer
                                Satisfaction Survey</span>
                        </div>
                        <div style="width: 25%" class="d-flex flex-column justify-content-center align-items-end">
                            <span style="font-size: 0.75rem">Date: <span
                                    style="font-weight: 600">{{$customerSurveyRegister ?
                                    $customerSurveyRegister->created_at->format('d M Y') : now()->format('d M
                                    Y')}}</span></span>
                        </div> --}}
                    </div>
                    <!--end of shift header to white background-->
                    @if($data)
                    <form id="form" class="mb-5">
                        {{csrf_field()}}

                        <!-- Dynamic Table Full -->
                        <div class="block block-rounded">
                            <div class="block-content block-content-full mt-2">
                                <div id="sortable-field" class="sortable-field">
                                    @php
                                    $customerProductIds = explode(',', $data->product);
                                    $products = App\Product::whereIn('id',
                                    $customerProductIds)->pluck('product')->toArray();
                                    $products = count($products) > 0 ? implode(',',$products) : $data->product;
                                    @endphp
                                    <div class="field-group" data-group="customer_name"
                                        data-index="{{array_shift($fieldIndex)}}">
                                        <div class="field-label">
                                            <div style="display: inline-block">Customer Name</div>
                                        </div>
                                        <div class="field-value">
                                            {{ $data->customer }}
                                        </div>
                                    </div>

                                    <div class="field-group" data-group="location"
                                        data-index="{{array_shift($fieldIndex)}}">
                                        <div class="field-label">
                                            <div style="display: inline-block">Location</div>
                                        </div>
                                        <div class="field-value">
                                            {{ $data->location }}
                                        </div>
                                    </div>

                                    <div class="field-group" data-group="products"
                                        data-index="{{array_shift($fieldIndex)}}">
                                        <div class="field-label">
                                            <div style="display: inline-block">Product/Services</div>
                                        </div>
                                        <div class="field-value">
                                            {{ $products }}
                                        </div>
                                    </div>
                                    @foreach ($customFields as $index => $customField)
                                    @php
                                    $fieldname = Str::slug($customField->field_name, '_');
                                    $rawValue = $customerSurveyRegister->{$fieldname} ?? '';
                                    $displayValue = null;
                                    $isFile = $customField->field_type == 'file';
                                    $isFileMultiple = $customField->field_type == 'file_multiple';

                                    $fileArray = [];

                                    if($isFile || $isFileMultiple){
                                    $decoded = json_decode($rawValue, true);
                                    if (is_array($decoded)) {
                                    $fileArray = $decoded;
                                    }

                                    }elseif (is_string($rawValue) && is_array(json_decode($rawValue, true))) {
                                    $decoded = json_decode($rawValue, true);
                                    if(in_array($customField->field_type,['multiselect','checkbox'])){
                                    $decoded = App\DropdownOption::whereIn('id',$decoded)->pluck('option')->toArray();
                                    }
                                    $displayValue = implode(', ', $decoded);
                                    } else {
                                    if(in_array($customField->field_type,['radio','select'])){
                                    $rawValue = App\DropdownOption::where('id',$rawValue)->value('option');
                                    }
                                    $displayValue = $rawValue;
                                    }
                                    @endphp
                                    <div class="field-group" data-group="products"
                                        data-index="{{array_shift($fieldIndex)}}">
                                        <div class="field-label">
                                            <div style="display: inline-block">{{ $customField->field_name }}</div>
                                        </div>
                                        <div class="field-value">
                                            @if (count($fileArray))
                                            <!-- View button opens modal -->
                                            <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal"
                                                data-target="#fileModal{{ $index }}">
                                                View Attachments
                                            </button>

                                            <!-- Modal for files -->
                                            <div class="modal fade" id="fileModal{{ $index }}" tabindex="-1"
                                                role="dialog" aria-labelledby="fileModalLabel{{ $index }}"
                                                aria-hidden="true">
                                                <div class="modal-dialog modal-lg" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">{{ $customField->field_name }} -
                                                                Attachments</h5>
                                                            <button type="button" class="close" data-dismiss="modal"
                                                                aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <table class="table table-bordered table-hover">
                                                                <thead>
                                                                    <tr>
                                                                        <th>#</th>
                                                                        <th>Filename</th>
                                                                        <th>Action</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($fileArray as $fileIndex => $filename)
                                                                    <tr>
                                                                        <td>{{ $fileIndex + 1 }}</td>
                                                                        <td>{{ Str::after($filename,'_') }}</td>
                                                                        <td>
                                                                            <a href="{{ asset('storage/customer_satisfaction/' . $filename) }}"
                                                                                class="btn btn-success btn-sm" download>
                                                                                Download
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            @else
                                            @if ($customField->field_type != 'password')
                                            {{$displayValue??'--'}}
                                            @else
                                            {{ $displayValue ? '*****' : '--' }}
                                            @endif

                                            @endif
                                        </div>
                                    </div>
                                    @endforeach
                                </div>

                                <br>
                                @if(count($errors) >0 )
                                @foreach($errors->all() as $error)
                                <div class='alert alert-warning'>
                                    {{ $error }}
                                </div>
                                @endforeach
                                @endif


                                <ul class='alert alert-warning d-none' id="error"></ul>

                                <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                                <br>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-vcenter js-dataTable-full" id="main_table">
                                        <input type="hidden" name="id" id="id" value="{{ $data->id}}">
                                        <input type="hidden" name="type" id="type" value="product">


                                        <thead id="end_user_thead">
                                            <tr class="z-index-class">
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize;">Sl.no</th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize;">
                                                    Questions
                                                </th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize;">
                                                    Excellent
                                                </th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize;">Good</th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize;">Average
                                                </th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize;">Poor</th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize;">N/A</th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize">Weightage
                                                </th>
                                                <th class="text-center"
                                                    style="font-size:10px;text-transform:capitalize">Comment</th>
                                            </tr>
                                        </thead>
                                        @php $no = 0;@endphp
                                        <tbody id="hse_thead">
                                            @foreach($customer_details as $c)
                                            <tr>
                                                <td class="text-center font-size-sm">{{ $no + 1 }}</td>
                                                <td class="text-left font-size-sm">
                                                    <label for="qp" style="font-size:10px;">{{ $c->question }}</label>
                                                    <input type="hidden" name="question[]" value="{{ $c->question }}">
                                                </td>
                                                <td class="text-center font-size-sm big"
                                                    onclick="changeRadio(this, '{{ $customer_details_count }}');expandCommentRow(this);">
                                                    <label>
                                                        <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                                            value="0.4"
                                                            onchange="changeQstn('{{ $customer_details_count }}')">
                                                    </label>
                                                </td>
                                                <td class="text-center font-size-sm big"
                                                    onclick="changeRadio(this, '{{ $customer_details_count }}');expandCommentRow(this);">
                                                    <label>
                                                        <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                                            value="0.3"
                                                            onchange="changeQstn('{{ $customer_details_count }}')">
                                                    </label>
                                                </td>
                                                <td class="text-center font-size-sm big"
                                                    onclick="changeRadio(this, '{{ $customer_details_count }}');expandCommentRow(this, 'Average');">
                                                    <label>
                                                        <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                                            value="0.2"
                                                            onchange="changeQstn('{{ $customer_details_count }}')">
                                                    </label>
                                                </td>
                                                <td class="text-center font-size-sm big"
                                                    onclick="changeRadio(this, '{{ $customer_details_count }}');expandCommentRow(this, 'Poor');">
                                                    <label>
                                                        <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                                            value="0.1"
                                                            onchange="changeQstn('{{ $customer_details_count }}')">
                                                    </label>
                                                </td>
                                                <td class="text-center font-size-sm big"
                                                    onclick="changeRadio(this, '{{ $customer_details_count }}');expandCommentRow(this);">
                                                    <label>
                                                        <input type="radio" name="qstn{{ $no }}" class="bigger-radio"
                                                            value="{{ $c->score }}"
                                                            onchange="changeQstn('{{ $customer_details_count }}')">
                                                    </label>
                                                </td>
                                                <td class="text-center " style="font-size:10px;width: 50px;">
                                                    <input type="hidden" class="score" name="score[]"
                                                        value="{{ $c->score }}">
                                                    <label for="score" style="font-size: 10px;"> {{ $c->score }}</label>
                                                </td>
                                                <td>
                                                    <Button class="btn btn-outline-primary comment-btn"
                                                        style="font-size:0.65rem" type="button"
                                                        onclick="expandRow(this)">Add
                                                        <svg class="accordion-chevron"
                                                            style="width: 12px; height: 12px;" fill="none"
                                                            stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                        </svg>
                                                    </Button>
                                                </td>
                                            </tr>
                                            <!-- EXPANDABLE COMMENT ROW -->
                                            <tr class="comment-row" style="display:none;">
                                                <td colspan="9" style="padding:10px;">
                                                    <div class="comment-box">
                                                        <label style="font-size:11px;font-weight:600;">
                                                            Comment <span class="label-span"></span></span>
                                                        </label>
                                                        <textarea name="question_comment[]" class="form-control"
                                                            rows="3" placeholder="Write your comment here..."
                                                            style="font-size:12px;resize:vertical;"></textarea>
                                                    </div>
                                                </td>
                                            </tr>
                                            @php $no++; @endphp
                                            @endforeach

                                        </tbody>

                                    </table>
                                </div>
                                <br>
                                <div class="form-group row">
                                    <div class="ml-auto mr-2">
                                        <button type="button" class="btn btn-danger /*ml-auto d-flex*/" id="add_btn"
                                            onclick="add()">
                                            View score
                                        </button>
                                    </div>
                                </div>
                                <div class="form-group row" id="show_chart">
                                    <div class="col-4">
                                        <table class="table table-bordered">
                                            <tbody class="bg-light small-font font-weight-bold">
                                                <tr>
                                                    <th scope="row" class="bg-excellent"></th>
                                                    <td>89-100</td>
                                                    <td>Excellent</td>
                                                </tr>
                                                <tr>
                                                    <th scope="row" class="bg-good"></th>
                                                    <td>74-89</td>
                                                    <td>Good</td>
                                                </tr>
                                                <tr>
                                                    <th scope="row" class="bg-fair"></th>
                                                    <td>59-74</td>
                                                    <td>Fair</td>
                                                </tr>
                                                <tr>
                                                    <th scope="row" class="bg-below-average"></th>
                                                    <td>39-59</td>
                                                    <td>Below Average</td>
                                                </tr>
                                                <tr>
                                                    <th scope="row" class="bg-poor"></th>
                                                    <td>0-39</td>
                                                    <td>Poor</td>
                                                </tr>

                                            </tbody>
                                        </table>

                                    </div>
                                    <div class="col-4 mt-4">
                                        <div class="text-center font-weight-bold" style="font-size:30px;"
                                            id="total_score">
                                            <canvas class="js-chartjs-donut" id="score_chart"></canvas>
                                            <p class="total-score">The actual score is <span id="full_score">0</span>%
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-4"></div>
                                </div>

                            </div>
                            <div class="form-group row">
                                <div class="col">
                                    <label for="comment">Remarks:</label>
                                    <textarea type="text" class="form-control" style="font-size: 13px;" id="comment"
                                        name="qstn_comment" rows="4" required="" placeholder="Enter Comment"></textarea>
                                </div>

                            </div>
                            <div class="form-group row">
                                <div class="col">
                                    <label for="filled_by_name">Filled by(Name):<span
                                            class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="filled_by_name" id="filled_by_name"
                                        required />
                                </div>
                                <div class="col">
                                    <label for="filled_by_position">Filled by(Position):</label>
                                    <input type="text" class="form-control" name="filled_by_position"
                                        id="filled_by_position" />
                                </div>
                            </div>
                            <div class="form-group row">
                                <div class="ml-auto mr-2">
                                    @if ($customerSurveyRegister)
                                    <a type="button" href="#lead_to_top" style="/*margin-left:550px;*/"
                                        class="btn btn-primary d-none" id="submit" onclick="submitForm()">
                                        Submit
                                    </a>
                                    @endif
                                </div>
                            </div>
                            @endif
                    </form>
                </div>

                <!-- END Dynamic Table Full -->
                <div>Powered by <a href="https://cgbod.com" target="_blank" class="text-underline">www.cgbod.com</a>
                </div>
                {{-- <img src="{{ asset('images/cgbod_logo.png') }}" alt="cgbod logo" width="110" height="30"> --}}

            </div>
            <!-- END Page Content -->
            <!-- END Main Container -->


            <!-- END Footer -->

            <!-- Apps Modal -->
            <!-- Opens from the modal toggle button in the header -->
            <div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps"
                aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="block block-rounded block-themed block-transparent mb-0">
                            <div class="block-header bg-primary-dark">
                                <h3 class="block-title">Options</h3>
                                <div class="block-options">
                                    <button type="button" class="btn-block-option" data-dismiss="modal"
                                        aria-label="Close">
                                        <i class="si si-close"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="block-content block-content-full">
                                <div class="row gutters-tiny">

                                    <div class="col-6">
                                        <!-- Products -->
                                        <a class="block block-rounded block-link-shadow bg-body"
                                            href="/user/vendormgmt">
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
                                        <!-- Products -->
                                        <a class="block block-rounded block-link-shadow bg-body"
                                            href="/user/vendor/report">
                                            <div class="block-content text-center" style="height:130px">
                                                <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Vendor report
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Products -->
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- END Apps Modal -->

</body>

<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/plugins/chart.js/Chart.bundle.min.js') }}"></script>

<script type="text/javascript" src="{{ asset('js/gauge.min.js')}}"></script>

<script>
    $(document).ready(function () {
        var savedOrder = @json($defaultFieldIndex);
        var $container = $('.sortable-field');
        var $allFields = $container.children('.field-group');
        // Map of index to element
        var fieldMap = {};
        $allFields.each(function () {
            var index = $(this).data('index');
            if (index !== undefined) {
                fieldMap[index] = $(this);
            }
        });
        // Remove all fields from container
        $allFields.detach();
        // Append elements in saved order
        if (Array.isArray(savedOrder)) {
            savedOrder.forEach(function (index) {
                if (fieldMap[index]) {
                    $container.append(fieldMap[index]);
                    delete fieldMap[index];
                }
            });
        }
        // Append remaining fields (not in savedOrder)
        $.each(fieldMap, function (index, $el) {
            $container.append($el);
        });
    })
</script>
<script>
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
    let selected_type = "{{ $type }}";
    let count_all = "{{ $customer_details_count }}";
    let error_selector = $('#error');
    let success_selector = $('#success_message');
    let submit_selector = $('#submit');

    // draw score chart

    let opts = {
        angle: 0.01, // The span of the gauge arc
        lineWidth: 0.5, // The line thickness
        radiusScale: 1, // Relative radius
        pointer: {
            length: 0.4, // // Relative to gauge radius
            strokeWidth: 0.050, // The thickness
            color: '#000000' // Fill color
        }
        , limitMax: 100, // If false, max value increases automatically if value > maxValue
        limitMin: 0, // If true, the min value of the gauge will be fixed
        colorStart: '#BF091E', // Colors
        colorStop: '#ff00bf', // just experiment with them
        strokeColor: '#E0E0E0', // to see which ones work best for you
        generateGradient: true
        , highDpiSupport: true, // High resolution support
        staticZones: [{
            strokeStyle: "#BF091E"
            , min: 0
            , max: 39
        }
            , {
            strokeStyle: "#F06B1A"
            , min: 40
            , max: 59
        }
            , {
            strokeStyle: "#FDC40E"
            , min: 60
            , max: 74
        }
            , {
            strokeStyle: "#88C32E"
            , min: 74
            , max: 89
        }
            , {
            strokeStyle: "#1A8D38"
            , min: 90
            , max: 100
        }
        ]
        , staticLabels: {
            font: "10px sans-serif", // Specifies font
            labels: [39, 59, 74, 89, 100], // Print labels at these values
            color: "#000000", // Optional: Label text color
            fractionDigits: 0 // Optional: Numerical precision. 0=round off.
        }

    };
    let target = document.getElementById('score_chart'); // your canvas element

    let gauge = new Gauge(target).setOptions(opts); // create sexy gauge!


    gauge.maxValue = 100; // set max gauge value
    gauge.setMinValue(0); // Prefer setter over gauge.minValue = 0
    gauge.animationSpeed = 32; // set animation speed (32 is default value)

    //gauge.set(overall_score) // set actual value
    gauge.set(0);

</script>
<script>
    let qstnArr = [];

    function changeQstn(count_all) {

        for (let i = 0; i < count_all; i++) {
            qstnArr[i] = $(`input[name='qstn${i}']:checked`).val();
        }

        let wholeArr = [];

        for (let j = 0; j < count_all; j++) {
            if (qstnArr[j]) {
                wholeArr[j] = qstnArr[j];
            }
        }
        let filtered = wholeArr.filter(function (el) {
            return el != null;
        });

        if (filtered.length === Number(count_all)) {
            let submit_selector = $('#submit');
            submit_selector.removeClass('d-none');
            submit_selector.addClass('d-inline-block');
        }

    }

    function changeRadio(self, count_all) {
        $(self).find('label').find('input').prop('checked', true);
        changeQstn(count_all);
    }


    $('.big').on('click', function () {
        $('.hli').removeClass('hli');
        $(this).addClass('hli').find('input').prop('checked', true)
    });

    function add() {

        error_selector.empty();

        let qstnArr = [];
        for (let i = 0; i < count_all; i++) {
            qstnArr[i] = $(`input[name='qstn${i}']:checked`).val();
        }

        let scoreArr = [];
        scoreArr = $("input[name='score[]']").map(function () {
            return this.value;
        }).get();

        $.ajax({
            data: {
                switch: 0
                , id: $("#id").val()
                , type: selected_type
                , qstn: qstnArr
                , score: scoreArr
                , _token: CSRF_TOKEN
            },

            type: 'POST'
            , url: "{{route('customer.ajax_evaluation')}}"
            , success: function (response) {
                $('#full_score').text(response.data.score);
                error_selector.addClass('d-none');
                error_selector.removeClass('d-block');
                gauge.set(response.data.score);
            }
            , error: function (err) {
                error_selector.removeClass('d-none');
                error_selector.addClass('d-block');
                if (err.status === 500) {
                    $('#error').append(`<li>Some server errors happened, we are trying to fix them soon.</li>`)
                } else if (err.status === 422) {
                    for (let i in err.responseJSON.errors) {
                        error_selector.append(`<li>${err.responseJSON.errors[i]}</li>`)
                    }
                }
                $('html, body').animate({
                    scrollTop: $('#error').offset().top - 100
                }, 500);



                $('#full_score').text(0);
                gauge.set(0);
            }
        });

    }

    function submitForm() {
        let isValid = true;
        let commentIsRequired = false;
        $("textarea[name='question_comment[]']").each(function () {
            const textarea = $(this);
            // Only validate textarea that is currently required
            if (textarea.prop('required')) {
                if ($.trim(textarea.val()) === '') {
                    isValid = false;
                    const commentRow = textarea.closest('.comment-row');
                    commentRow.show();
                    textarea.addClass('is-invalid');
                    // Remove existing error
                    textarea.next('.comment-error').remove();
                    // Add error message
                    textarea.after(
                        '<span class="comment-error text-danger" style="font-size:11px;">Comment is required.</span>'
                    );

                    commentIsRequired = true;
                }
            }
        });

        // frontend validation Filled by(Name)
        let filledByName = $('#filled_by_name');
        if (filledByName.val() == '') {
            isValid = false;
            filledByName.addClass('is-invalid');
            // Remove existing error
            filledByName.next('.comment-error').remove();
            filledByName.after(
                '<span class="comment-error text-danger" style="font-size:11px;">Filled by name is required.</span>'
            );
        }

        if (commentIsRequired) {
            // Scroll to the first comment row
            let firstInvalid = $('#hse_thead').find('.is-invalid').first();
            $('html, body').animate({
                scrollTop: firstInvalid.offset().top - 100
            }, 500);

            // Focus the textarea
            firstInvalid.focus();

            return false
        }

        if (filledByName.val() == '') {
            $('html, body').animate({
                scrollTop: filledByName.offset().top - 100
            }, 500);

            return false;
        }

        error_selector.empty();
        error_selector.addClass('d-none');

        submit_selector.attr('disabled', 'disabled');

        let survey_register_id = "{{ $customerSurveyRegister ? $customerSurveyRegister->id : 0 }}";
        let qstnArr = [];
        for (let i = 0; i < count_all; i++) {
            qstnArr[i] = $(`input[name='qstn${i}']:checked`).val();
        }

        let scoreArr = [];
        scoreArr = $("input[name='score[]']").map(function () {
            return this.value;
        }).get();

        let questionsArr = [];
        questionsArr = $("input[name='question[]']").map(function () {
            return this.value;
        }).get();

        let questionCommentArr = $("textarea[name='question_comment[]']").map(function () {
            return this.value;
        }).get();
        $.ajax({
            data: {
                switch: 1,
                survey_register_id: survey_register_id,
                id: $("#id").val(),
                type: selected_type,
                qstn: qstnArr,
                score: scoreArr,
                questions: questionsArr,
                question_comments: questionCommentArr,
                filled_by_name: $('#filled_by_name').val(),
                filled_by_position: $('#filled_by_position').val(),
                customer_name: $('#customer_name').text(),
                customer_location: $('#customer_location').text(),
                comment: $('#comment').val(),
                _token: CSRF_TOKEN
            },

            type: 'POST'
            , url: "{{route('customer.ajax_evaluation')}}"
            , success: function (response) {
                error_selector.addClass('d-none');
                error_selector.removeClass('d-block');

                //Set score
                $('#full_score').text(response.data.score);
                gauge.set(response.data.score);

                submit_selector.attr('disabled', false);

                success_selector.removeClass('d-none');
                success_selector.addClass('d-block');
            }
            , error: function (err) {
                error_selector.removeClass('d-none');
                error_selector.addClass('d-block');
                if (err.status === 500) {
                    $('#error').append(`<li>Some server errors happened, we are trying to fix them soon.</li>`)
                } else if (err.status === 422) {
                    for (let i in err.responseJSON.errors) {
                        $('#error').append(`<li>${err.responseJSON.errors[i]}</li>`)
                    }
                }
                $('html, body').animate({
                    scrollTop: $('#error').offset().top - 100
                }, 500);
            }
        });
    }


</script>

<script>
    $(document).on('input', "textarea[name='question_comment[]']", function () {
        if ($.trim($(this).val()) !== '') {
            $(this).removeClass('is-invalid');
            $(this).next('.comment-error').remove();
        }
    });

    $('#filled_by_name').on('input', function () {
        if ($.trim($(this).val()) !== '') {
            $(this).removeClass('is-invalid');
            $(this).next('.comment-error').remove();
        }
    });

    function expandRow(button) {

        // Get the question row
        const currentRow = button.closest('tr');

        // The comment row is immediately after it
        const commentRow = currentRow.nextElementSibling;

        if (commentRow.style.display === 'none' || commentRow.style.display === '') {

            // Show comment row
            commentRow.style.display = 'table-row';

            const chevron = button.querySelector('.accordion-chevron');
            chevron.classList.toggle('rotated');
        } else {

            // Hide comment row
            commentRow.style.display = 'none';

            const chevron = button.querySelector('.accordion-chevron');
            chevron.classList.toggle('rotated');
        }
    }

    function expandCommentRow(cell, rating = null) {

        // Get the current question row
        const questionRow = cell.closest('tr');

        // The comment row is immediately after it
        const commentRow = questionRow.nextElementSibling;

        // Show the comment row
        if (commentRow && commentRow.classList.contains('comment-row')) {
            const labelSpan = commentRow.querySelector('.label-span');
            const textarea = commentRow.querySelector('textarea');
            if (rating) {
                if ($(commentRow).css('display') != 'table-row') {
                    let button = questionRow.querySelector('.comment-btn');
                    const chevron = button.querySelector('.accordion-chevron');
                    chevron.classList.toggle('rotated');

                }
                $(labelSpan).show();
                commentRow.style.display = 'table-row';
                $(labelSpan).text('*(Mandatory for ' + rating + ')');
                // Focus textarea
                if (textarea) {
                    textarea.focus();
                    $(textarea).prop('required', true);
                }
            } else {
                $(labelSpan).hide();
                $(textarea).prop('required', false);
                $(textarea).removeClass('is-invalid');
                $(textarea).next('.comment-error').remove();
            }
        }

    }
</script>
<script src="{{asset('js/plugins/flatpickr/flatpickr.min.js')}}"></script>

</html>
@endsection