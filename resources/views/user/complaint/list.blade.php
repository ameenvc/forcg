@extends('pages.datatables')
@section('exportadd')
    @if(Gate::allows('edit-complaint') || Gate::allows('edit-all'))
        <button type="button" class="btn btn-outline-primary risk-header-button" id="edit" disabled>
            <i class="fa fa-edit" aria-hidden="true"></i> Edit selected
        </button>
    @endif
    @if(Gate::allows('delete-complaint') || Gate::allows('delete-all'))
        <button type="button" class="btn btn-outline-danger risk-header-button" id="del" disabled>
            <i class="fa fa-trash" aria-hidden="true"></i> Delete selected
        </button>
    @endif
    <button type="button" class="btn btn-outline-primary risk-header-button" onclick="window.print()">
        <i class="fa fa-print" aria-hidden="true"></i> Print
    </button>
    <button type="button" class="btn btn-outline-primary risk-header-button" data-toggle="modal" data-target="#uploadModal">
        <i class="fa fa-upload" aria-hidden="true"></i> Import customers
    </button>
    <a href="{{ url('/user/complaint/addcustomer') }}" class="btn btn-primary risk-header-button">
        <i class="fa fa-plus" aria-hidden="true"></i> Add customer
    </a>
@endsection
@section('record-workflow-register', 'true')
@section('record-workflow-module', 'complaint')
@section('record-workflow-title', 'Customers')
@section('content')
<div class="content" style="width:100%;">
    @if(count($errors) >0 )
        @foreach($errors->all() as $error)
        <div class='alert alert-warning'>
                {{ $error }}
        </div>
        @endforeach
    @endif
    @if(Session::has('msg'))
        <div class="alert alert-primary">
            <a class="close" data-dismiss="alert">×</a>
                {!!Session::get('msg')!!}
        </div>
    @endif
    <div class="block block-rounded customer-register-card">
        <div class="block-content block-content-full">
            <div id="content" class="table-responsive customer-table-scroll" tabindex="0" role="region" aria-label="Customers">
                <table class="table table-bordered table-striped table-vcenter record-register-table" data-customer-register id="customerTable" style="width:100%;">
                    <thead>
                        <tr>
                            <th scope="col" class="customer-select-column" id="firstColumn">
                                <input type="checkbox" id="selectAll" aria-label="Select all customers on this page">
                            </th>
                            <th scope="col" data-record-serial data-searchable="false">No.</th>
                            <th scope="col">Customer ID</th>
                            <th scope="col">Customer code</th>
                            <th scope="col" class="customer-name-column">Customer name</th>
                            <th scope="col">Location</th>
                            <th scope="col">Contact email</th>
                            <th scope="col" data-orderable="false">Products and services</th>
                            <th scope="col" class="customer-action-column" data-orderable="false">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div id="viewModal" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="customer-preview-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="risk-detail-eyebrow">Customer details</span>
                    <h2 class="modal-title" id="customer-preview-title">Customer</h2>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close customer details">&times;</button>
            </div>
            <div class="modal-body rq-body">
                <section class="rq-section">
                    <h3>Customer and products</h3>
                    <dl class="rq-facts rq-two">
                        <div><dt>Customer ID</dt><dd id="customer-id"></dd></div>
                        <div><dt>Customer code</dt><dd id="customercode"></dd></div>
                        <div><dt>Products and services</dt><dd id="product"></dd></div>
                        <div><dt>Location</dt><dd id="location"></dd></div>
                        <div><dt>Country</dt><dd id="country"></dd></div>
                        <div><dt>State</dt><dd id="state"></dd></div>
                    </dl>
                </section>
                <section class="rq-section">
                    <h3>Contact details</h3>
                    <dl class="rq-facts rq-two">
                        <div><dt>Email</dt><dd id="contact"></dd></div>
                        <div><dt>Phone</dt><dd id="phone"></dd></div>
                        <div><dt>Survey email recipients</dt><dd id="extraemails"></dd></div>
                    </dl>
                </section>
            </div>
            <div class="modal-footer rq-footer">
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<div id="uploadModal" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="customer-import-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="customer-import-title">Import customers</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close import">&times;</button>
            </div>
            <div class="modal-body rq-body">
                <section class="rq-section">
                    <h3>Customer workbook</h3>
                    <label for="customer_details">Excel file</label>
                    <input type="file" name="customer_details" id="customer_details" class="form-control" accept=".xlsx,.xls" required>
                </section>
                <section class="rq-section">
                    <h3>Workbook format</h3>
                    <ul class="mb-2">
                        <li>Use one worksheet with no merged cells.</li>
                        <li>Customer name, products and country are required. Customer code is optional.</li>
                        <li>Use the product names already listed in Products and services.</li>
                    </ul>
                    <p class="rq-prose">Keep the headings in this order: <code>customer_name, products, country, state, location, customer_code, email, phone, customer_email_addresses</code>.</p>
                    <a href="{{ asset('images/complaint/add_customer_excel_example.png') }}" target="_blank" rel="noopener">View sample workbook layout</a>
                </section>
            </div>
            <div class="modal-footer rq-footer">
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn rq-button rq-primary" id="upload" onclick="uploadExcel()">Import customers</button>
            </div>
        </div>
    </div>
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
                        {{-- <p>

                            <div class="col-6">
                                <!-- CRM -->
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/complaint/add">
                                    <div class="block-content text-center">
                                        <i class="si si-speedometer fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Add Complaint
                                        </p>
                                    </div>
                                </a>
                                <!-- END CRM -->
                            </div> --}}

                        <div class="col-6">
                            <!-- Products -->

                            <a class="block block-rounded block-link-shadow bg-body" href="/user/complaint/addcustomer">
                                <div class="block-content text-center">
                                    <i class="fas fa-plus-square fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Add Customers
                                    </p>
                                </div>
                            </a>
                            <!-- END Products -->
                        </div>
                        <div class="col-6">
                            <!-- Sales -->

                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaintmgmt">
                                <div class="block-content text-center">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        <br>Register
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>
                        <div class="col-6">

                            <!-- Payments -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaint/list">
                                <div class="block-content text-center">
                                    <i class="fas fa-address-card fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Customer List
                                    </p>
                                </div>
                            </a>
                            <!-- END Payments -->
                        </div>
                        <div class="col-6">

                            <!-- Payments -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaint/my">
                                <div class="block-content text-center">
                                    <i class="fas fa-clone fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        My Complaints
                                    </p>
                                </div>
                            </a>
                            <!-- END Payments -->
                        </div>
                        <div class="col-6">
                            <br>
                            <!-- Payments -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaint/closedc" style="margin-top:-16px">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-check-circle fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        <br>Closed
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
@endsection

@section('js_after')
    @parent
<script>
    $(document).ready(function(){
        const register = $('#customerTable');
        const updateSelection = () => {
            const choices = register.find('tbody .selectItem');
            const selected = choices.filter(':checked').length;
            $('#selectAll').prop({
                checked: choices.length > 0 && selected === choices.length,
                indeterminate: selected > 0 && selected < choices.length,
                disabled: choices.length === 0
            });
            $('#edit, #del').prop('disabled', selected === 0);
        };
        const safeText = $.fn.dataTable.render.text();
        const textCell = (value, type, row, meta) => safeText.display(value || '—', type, row, meta);
        register.DataTable({
            processing:true,
            serverSide:true,
            ajax:{
                url: window.location.protocol + "//" + window.location.host + "/user/complaint/getAllCustomers",
                type: 'GET',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                dataSrc: function(json) {
                    return json.data;
                }
            },
            columns: [
                {
                    data: 'id',
                    className: 'customer-select-column',
                    render: function (data, type, row, meta) {
                        return `<input class="text-center font-size-sm selectItem" type="checkbox" id="${Number(row.id)}" name="id[]" aria-label="Select customer">`;
                    },
                    orderable: false
                },
                {
                    data: 'id',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                    orderable: false
                },
                { data: 'id', render: textCell },
                { data: 'pin', render: textCell },
                {
                    data: 'customer',
                    render: (value, type, row, meta) => type === 'display'
                        ? `<button type="button" class="customer-name-link" data-customer-preview="${Number(row.id)}">${textCell(value, type, row, meta)}</button>`
                        : value
                },
                { data: 'location', render: textCell },
                { data: 'email', render: textCell },
                { data: 'product_name', render: textCell, orderable: false },
                {
                    data: 'id',
                    className: 'customer-action-column',
                    render: function (data) {
                        return `<button type="button" class="btn btn-sm register-view-button" data-customer-preview="${Number(data)}" title="Quick view" aria-label="Quick view">
                                    <i class="far fa-eye" aria-hidden="true"></i>
                                </button>`;
                    },
                    orderable: false
                }
            ],
            pageLength: 25,
            order: [],
            drawCallback: function() {
                updateSelection();
            },
            language: {
                info: "Page <strong>_PAGE_</strong> of <strong>_PAGES_</strong>",
                infoEmpty: "No entries to show",
                infoFiltered: "",
                paginate: {
                    previous: '<i class="fa fa-angle-left"></i>',
                    next: '<i class="fa fa-angle-right"></i>',
                },
            },
            lengthMenu: [
                [25, 50, 75, 100, 500,1000,1500,2000],
                ['25', '50', '75', '100', '500','1000','1500','2000']
            ],
        });
        $('#selectAll').on('change', function () {
            register.find('tbody .selectItem').prop('checked', this.checked);
            updateSelection();
        });
        register.on('change', '.selectItem', updateSelection);
        register.on('click', '[data-customer-preview]', function () {
            ViewBtn(Number(this.dataset.customerPreview));
        });
    });
</script>
<script>
    function ViewBtn(id) {
        var formData = new FormData();
        formData.append('id',id);
        $.ajax({
            url: window.location.protocol + "//" + window.location.host +'/user/complaint/viewcustomermodal',
            type: 'POST',
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                'accept': 'application/json'
            },
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#customer-preview-title').text(response.customername || 'Customer');
                $('#customer-id').text(id);
                $('#customercode').text(response.customercode || 'Not recorded');
                $('#location').text(response.location || 'Not recorded');
                $('#contact').text(response.contact || 'Not recorded');
                $('#product').text(response.products || 'Not recorded');
                $('#country').text(response.country || 'Not recorded');
                $('#state').text(response.state || 'Not recorded');
                $('#phone').text(response.phone || 'Not recorded');
                $('#extraemails').text(response.customer_survey_emails || 'Not recorded');
                $('#viewModal').modal('show');
            },
            error: function () {
                Swal.fire({icon: 'error', text: 'Customer details could not be loaded. Please try again.'});
            },
        });
    }
    function uploadExcel(){
        var formData = new FormData();
        var fileInput = $('#customer_details')[0].files[0];
        if (fileInput) {
            formData.append('customer_details', fileInput);
            Swal.fire({
                text: 'Please wait! Processing your request...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            $.ajax({
                url: "{{ url('/user/complaint/addcustomerexcel') }}",
                type: 'POST',
                headers: {
                    'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                    'accept': 'application/json'
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        Swal.close();
                        Swal.fire({
                            icon: 'success',
                            text: response.message
                        });
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    } else {
                        if (response.errors) {
                            var err = response.errors;
                            if(response.errors.customer_details){
                                err = response.errors.customer_details;
                            }
                            Swal.close();
                            Swal.fire({
                                icon: 'warning',
                                text: err
                            });
                        } else {
                            Swal.close();
                            Swal.fire({
                                icon: 'error',
                                text: response.message
                            });
                        }
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    Swal.close();
                    Swal.fire({
                        icon: 'error',
                        text: 'Internal Server Error, we are trying to fix them soon.'
                    });
                },
            });
        } else {
            Swal.fire({
                text: "Please select a file to upload."
                , icon: "error"
                , showCancelButton: true
                , showConfirmButton: false
                , cancelButtonColor: "#d33"
                , cancelButtonText: "Close"
            , });
        }
    }
</script>

{{-- --------edit  button ------------}}
<script>
    $("#edit").click(function() {
        var dataArr = new Array();
        var group = new Array();
        var d;
        var all;
        var selectAll;
        if ($('#customerTable tbody .selectItem:checked').length > 0) {
            $('#customerTable tbody .selectItem:checked').each(function() {
                var id = $(this).attr('id');
                if (id !== 'selectAll') {
                    dataArr.push(id);
                }
            });
            all = dataArr.join(", ");
            group.push(all);
            if(all){
                Swal.fire({
                    text: 'Please wait! You are being redirected to the edit page...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                var formData2  = new FormData();
                formData2.append('id',all);
                $.ajax({
                    type: 'POST',
                    headers: {
                        'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                        'accept': 'application/json'
                    },
                    data: formData2,
                    processData: false,
                    contentType: false,
                    url: "{{route('editcustomer')}}",
                    success: function(response) {
                        window.location.assign(response.redirect_url);
                    },
                    error: function(response) {
                        console.log(response);
                    }
                });
            }else{
                Swal.fire({
                    text: "No Record Selected."
                    , icon: "error"
                    , showCancelButton: true
                    , showConfirmButton: false
                    , cancelButtonColor: "#d33"
                    , cancelButtonText: "Close"
            , });
            }

        } else {
            Swal.fire({
                text: "No Record Selected."
                , icon: "error"
                , showCancelButton: true
                , showConfirmButton: false
                , cancelButtonColor: "#d33"
                , cancelButtonText: "Close"
            , });
        }
    });
    $("#del").click(function() {
        var dataArr = new Array();
        var group = new Array();
        var d;
        var all;
        if ($('#customerTable tbody .selectItem:checked').length > 0) {
            $('#customerTable tbody .selectItem:checked').each(function() {
                var id = $(this).attr('id');
                if (id !== 'selectAll') {
                    dataArr.push(id);
                }
            });
            all = dataArr.join(", ");
            var formData = new FormData();
            if(all){
                formData.append('id',all);
                Swal.fire({
                    text: 'Please wait! Processing your request...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                $.ajax({
                    url: "{{route('deletecustomer')}}",
                    type: 'POST',
                    headers: {
                        'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                        'accept': 'application/json'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.close();
                        Swal.fire({
                            icon: 'success',
                            text: "Customers have been deleted successfully!"
                        });
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    }
                    , error: function(response) {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            text: "Internal Server Error, we are trying to fix them soon."
                        });
                    }
                });
            }else{
                Swal.fire({
                    text: "No Record Selected."
                    , icon: "error"
                    , showCancelButton: true
                    , showConfirmButton: false
                    , cancelButtonColor: "#d33"
                    , cancelButtonText: "Close"
            , });
            }


        } else {
            Swal.fire({
                text: "No Record Selected."
                , icon: "error"
                , showCancelButton: true
                , showConfirmButton: false
                , cancelButtonColor: "#d33"
                , cancelButtonText: "Close"
            , });
        }
    });

</script>
@endsection
