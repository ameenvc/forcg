@extends('pages.datatables')
@section('content')
@include('user.customer.shared.assets')
<div class="content cs-workspace risk-module-page" data-cs-register
    data-list-url="{{ url('/user/complaint/getAllCustomers') }}"
    data-detail-url="{{ url('/user/complaint/viewcustomermodal') }}"
    data-history-url="{{ url('/user/customer/history') }}"
    data-survey-url="{{ route('customer.ajax_short_url') }}"
    data-can-send-survey="{{ $canSendSurvey ? '1' : '0' }}"
    data-email-url="{{ route('customer.ajax_send_mail') }}"
    data-edit-url="{{ route('editcustomer') }}"
    data-delete-url="{{ route('deletecustomer') }}">
    @include('user.customer.shared.header',['csTitle'=>'Customer register','csAction'=>[url('/user/complaint/addcustomer').'?from=customer-satisfaction','Add customer','btn-primary']])
    @include('user.customer.shared.nav',['csPage'=>'register'])
    @if($errors->has('excel_data'))<p class="alert alert-danger" role="alert">{{ $errors->first('excel_data') }}</p>@endif
    @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
    <section class="cs-panel">
        <div class="cs-toolbar">
            <label class="register-search"><i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">Search customers</span><input type="search" class="form-control" data-cs-search placeholder="Search customers, locations or products"></label>
            <div class="cs-bulk" data-cs-selection hidden>
                <span data-cs-selection-count aria-live="polite"></span>
                @canany(['edit-complaint','edit-all'])<button type="button" class="btn btn-outline-primary" data-cs-bulk="edit">Edit selected</button>@endcanany
                @canany(['delete-complaint','delete-all'])<button type="button" class="btn btn-outline-danger" data-cs-bulk="delete">Delete selected</button>@endcanany
            </div>
            @if(auth('admin')->check() || Gate::any(['edit-complaint','edit-all']))
                <button type="button" class="btn btn-outline-primary ml-sm-auto" data-toggle="modal" data-target="#cs-import">Import Excel</button>
            @endif
            <button type="button" class="btn btn-outline-primary" data-cs-print><i class="fa fa-print mr-1" aria-hidden="true"></i>Print page</button>
            <label class="cs-rows">Rows <select class="form-control" data-cs-rows><option>10</option><option selected>25</option><option>50</option><option>100</option></select></label>
        </div>
        <p data-cs-register-message class="cs-inline-feedback" role="status" hidden></p>
        <div class="table-responsive">
            <table id="customerTable" class="table risk-module-table cs-table">
                <thead><tr>
                    <th scope="col"><input type="checkbox" data-cs-select-page aria-label="Select customers on this page"></th>
                    <th scope="col">Customer</th><th scope="col">Location</th><th scope="col">Contact email</th><th scope="col">Product / service</th><th scope="col">Actions</th>
                </tr></thead><tbody></tbody>
            </table>
        </div>
    </section>
    @if(auth('admin')->check() || Gate::any(['edit-complaint','edit-all']))
    <div id="cs-import" class="modal fade cs-dialog" tabindex="-1" role="dialog" aria-labelledby="cs-import-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
            <form action="{{ route('customer.excel_upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h2 class="modal-title" id="cs-import-title">Import customers</h2><button class="close" type="button" data-dismiss="modal" aria-label="Close">×</button></div>
                <div class="modal-body">@include('user.customer.shared.import-fields')</div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Import workbook</button></div>
            </form>
        </div></div>
    </div>
    @endif
    <div id="cs-customer" class="modal fade cs-dialog" tabindex="-1" role="dialog" aria-labelledby="cs-customer-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
            <div class="modal-header"><h2 id="cs-customer-title" class="modal-title">Customer details</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button></div>
            <div class="modal-body">
                <p data-cs-detail-status role="status"></p>
                <dl class="cs-facts">
                    @foreach(['customercode'=>'Customer code','location'=>'Location','contact'=>'Contact','products'=>'Product / service','country'=>'Country','state'=>'State','phone'=>'Phone','customer_survey_emails'=>'Survey recipients'] as $key=>$label)
                        <div><dt>{{ $label }}</dt><dd data-cs-field="{{ $key }}">—</dd></div>
                    @endforeach
                </dl>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-dismiss="modal">Close</button></div>
        </div></div>
    </div>
    @if($canSendSurvey)
    <div id="cs-request" class="modal fade cs-dialog" tabindex="-1" role="dialog" aria-labelledby="cs-request-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
            <form data-cs-request-form>
                <div class="modal-header"><div><h2 id="cs-request-title" class="modal-title">Request survey</h2><p class="mb-0 text-muted" data-cs-request-customer></p></div><button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button></div>
                <div class="modal-body">
                    <p class="cs-inline-feedback" data-cs-request-feedback role="status" hidden></p>
                    <div class="form-group"><label for="cs-survey-type">Survey type *</label><select class="form-control" id="cs-survey-type" name="type" required><option value="">Select a survey type</option>@foreach($surveyTypes as $key=>$label)<option value="{{ $key }}" {{ empty($questionCounts[$key]) ? 'disabled' : '' }}>{{ $label }}{{ empty($questionCounts[$key]) ? ' · no questions' : '' }}</option>@endforeach</select></div>
                    <div class="form-group"><label for="cs-emails">Recipient emails *</label><input class="form-control" type="email" multiple required id="cs-emails" name="customer_emails" aria-describedby="cs-emails-help"><small class="form-text text-muted" id="cs-emails-help">Separate addresses with commas.</small></div>
                    @foreach($requestFields as $field)
                        @include('user.customer.shared.custom-field')
                    @endforeach
                    <div class="form-group mb-0"><label for="cs-survey-link">Survey link</label><input class="form-control" id="cs-survey-link" readonly hidden><button type="button" class="btn btn-outline-primary" data-cs-copy disabled>Generate and copy link</button></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Send survey</button></div>
            </form>
        </div></div>
    </div>
    @endif
</div>
@endsection
