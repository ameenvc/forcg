@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.multiselect')
@section('record-workflow-module', 'opportunity')
@section('record-workflow-title', 'Change responsibility')
@section('record-workflow-record', 'true')
@section('content')
<style>
    .breadcrumb>li+li:before {
        display: none !important;
    }
    .select2-results__options{
        font-size:12px !important;
    }
    .breadcrumb {
        font-size: 15px;
        padding: 0.75rem 1.25rem;
        background: #F6F7F9;
        border-bottom-right-radius: 0;
        border-bottom-left-radius: 0;
    }
</style>
<!-- Page Content -->
<div class="content">
    <!-- Horizontal -->
    <div class="block block-rounded record-intake-card">
        <div class="block-content block-content-full">
            <div class="row">
                <div class="col-lg-12">
                    <!-- Form Horizontal - Default Style -->
                    <form class="record-workflow-form risk-module-form" enctype="multipart/form-data" action="{{route('opportunity.submitoppresponsibility')}}" method="post" files="true">
                        @if(request()->boolean('_dialog'))
                            <input type="hidden" name="_dialog" value="1">
                        @endif
                        <p class="record-intake-hint">Choose who will own the opportunity and review the current assignments.</p>
                        @include('shared.forms.submission-errors')
                        {{csrf_field()}}

                        <input type="hidden" name="id" value="{{$data->id}}">

                        @if(Session::has('msg'))
                        <div class="alert alert-primary">
                            <a class="close" data-dismiss="alert">×</a>
                            {!!Session::get('msg')!!}
                        </div>
                        @endif
                        <div class="row">
                            <div class="form-group col-sm-4">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="reportedby">Reported By</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="reportedby" name="reportedby" value="{{App\User::where('employeeid',$data->postedby)->value('name')}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-sm-4">
                                <label class="col-sm-12 col-form-label" for="opportunityid" style="font-size:13px;">Opportunity ID</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="oppid" name="oppid" style="font-size:13px;" value="{{$data->dep_id}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-sm-4">
                                <label class="col-sm-12 col-form-label" for="title" style="font-size:13px;">Opportunity Name</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="name" style="font-size:13px;" name="name" value="{{$data->oppname}}" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="type" style="font-size:13px;">Type</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="type" name="type" style="font-size:13px;" value="{{$type}}" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-4">
                                <label class="col-sm-12 col-form-label" for="department" style="font-size:13px;">Responsible Department<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select class="form-control js-select2" name="department" id="department" style="font-size:13px;width:100%;" required="true" placeholder="Choose a Department" onchange="chooseDivision($(this).val())">
                                        @if(count($departments)>0)
                                        @foreach($departments as $dep)
                                        <option value="{{$dep->id}}" style="font-size:13px;" <?php if($data->department==$dep->id) {?> selected <?php } ?>> {{$dep->departmentname}}</option>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <input type="hidden" id="division_val" value="{{ $data->division_id }}" />
                            <input type="hidden" id="area_val" value="{{ $data->area_id }}" />

                            <div class="form-group col-sm-4 d-none" id="division">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="division">Responsible Division</label>
                                <div class="col-sm-12">
                                    <select class="form-control js-select2" id="division_select" name="division" style="font-size: 13px;width:100%;" placeholder="Division" onchange="chooseArea($(this).val())">
                                        <option value="0" disabled>Choose Responsible Division</option></br>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group col-sm-4 d-none" id="area">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="area">Responsible Sub Division</label>
                                <div class="col-sm-12" id="action_number" name="action">
                                    <select class="form-control js-select2" id="area_select" name="area" style="font-size: 13px;width:100%;" placeholder="Sub Division">
                                        <option value="0" disabled>Choose Responsible Sub Division</option></br>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="responsible_person" style="font-size:13px;">Responsible Person<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select data-people-select class="form-control js-select2" id="responsible_person" name="responsible_person" required="true" style="font-size:13px;width:100%;" data-placeholder="Choose responsibility">
                                        <option value="" selected disabled>Choose responsibility</option>
                                        @if(count($users)>0)
                                            @foreach($users as $user)
                                            <option value="{{$user->email}}" style="font-size:13px;" {{$user->email==$data->responsibility?'selected':''}}> {{$user->name}}</option></br>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="targetdate" style="font-size:13px;">Target Date</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="targetdate" style="font-size:13px;" name="targetdate" value="{{date('d-m-Y',strtotime($data->tardate))}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-sm-6 mb-0">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="opportunityapprover_id">Opportunity Approver<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <div class="form-group" style="color:#666666">
                                        <select {{ $data->status == 'Review Pending' || $data->status == 'Disapproved' ? '' : 'disabled'  }} class="js-select2 form-control" style="font-size: 13px;width:100%;" id="opportunityapprover_id" name="opportunityapprover_id" required="true">
                                            <option value="" selected disabled>Select Approver</option>
                                            @if(count($opportunityapprovers)> 0 )
                                                @foreach($opportunityapprovers as $opportunityapprover)
                                                    @continue(!$opportunityapprover->user)
                                                    <option value="{{$opportunityapprover->user->id}}" {{ $data->opportunityapprover_id == $opportunityapprover->user->id ? 'selected' : '' }}> {{ $opportunityapprover->user->name }}</option></br>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group col-sm-6 mb-0">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="closurereviewer_id">Closure Reviewer<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <div class="form-group" style="color:#666666">
                                        <select data-people-select class="js-select2 form-control" style="font-size: 13px;width:100%;" id="closurereviewer_id" name="closurereviewer_id" required="true">
                                            <option value="" selected disabled>Select Reviewer</option>
                                            @if(count($closurereviewers)> 0 )
                                                @foreach($closurereviewers as $closurereviewer)
                                                    @continue(!$closurereviewer->user)
                                                    <option value="{{$closurereviewer->user->id}}" {{ $data->closurereviewer_id == $closurereviewer->user->id ? 'selected' : '' }}> {{ $closurereviewer->user->name }}</option></br>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="impl_status" style="font-size:13px;">Action Status</label>
                                @php
                                    if($data->actionstatus=='Not Started-0%'){
                                        $bgcolor_0='#D32F2F';
                                        $bgcolor_25=$bgcolor_50=$bgcolor_100='';
                                        $color_0='#000';
                                        $color_25=$color_50=$color_100='#5179d6';
                                    }elseif($data->actionstatus=='Progress-25%'){
                                        $bgcolor_0 = $bgcolor_25='#F57C00';
                                        $bgcolor_50=$bgcolor_100='';
                                        $color_25=$color_0='#000';
                                        $color_50=$color_100='#5179d6';
                                    }elseif($data->actionstatus=='Partially Completed-50%'){
                                        $bgcolor_0 = $bgcolor_25=$bgcolor_50='#FFC107';
                                        $bgcolor_100='';
                                        $color_0 = $color_25=$color_50='#000';
                                        $color_100='#5179d6';
                                    }elseif($data->actionstatus=='Completed-100%'){
                                        $bgcolor_0 = $bgcolor_25=$bgcolor_50=$bgcolor_100='#4CAF50';
                                        $color_0 = $color_25=$color_50=$color_100='#000';
                                    }else{
                                        $bgcolor_0 = $bgcolor_25=$bgcolor_50=$bgcolor_100='';
                                        $color_0 = $color_25=$color_50=$color_100='';
                                    }
                                @endphp
                                <div class="btn-group btn-group-toggle col-sm-12" data-toggle="buttons">
                                    <label class="btn btn-sm btn-outline-primary disabled" id="btn-not-started" style="font-size: 10px;background-color:{{$bgcolor_0}};color:{{$color_0}};" aria-disabled="true">
                                        Not started-0%
                                    </label>
                                    <label class="btn btn-sm btn-outline-primary disabled" id="btn-progress" style="font-size: 10px;background-color:{{$bgcolor_25}};color:{{$color_25}};" aria-disabled="true">
                                        Progress-25%
                                    </label>
                                    <label class="btn btn-sm btn-outline-primary disabled" id="btn-partially-completed" style="font-size: 10px;background-color:{{$bgcolor_50}};color:{{$color_50}};" aria-disabled="true">
                                        Partially completed-50%
                                    </label>
                                    <label class="btn btn-sm btn-outline-primary disabled" id="btn-completed" style="font-size: 10px;background-color:{{$bgcolor_100}};color:{{$color_100}};" aria-disabled="true">
                                    Completed-100%
                                    </label>
                                </div>

                            </div>
                            <div class="col-sm-12 text-right pr-4">
                                <button type="submit" for="submit"  class="btn btn-primary" data-toggle="click-ripple"  onclick="return confirm('Do you want to proceed ? ')" style="font-size: 13px;" >Submit</button>
                            </div>
                        </div>
                    </form>
                    <!-- END Form Horizontal - Default Style -->

                </div>
            </div>
        </div>
    </div>
    <!-- END Horizontal -->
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
                            <a class="block block-rounded block-link-shadow bg-body" href="{{ route('opportunity.oppindex') }}">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Register
                                    </p>
                                </div>
                            </a>
                        </div>

                        <div class="col-6">
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('opportunity.oppaccomplished') }}">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-check-square fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Accomplished
                                    </p>
                                </div>
                            </a>
                        </div>

                        <div class="col-6">
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('opportunity.oppanalysis') }}">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-clone fa-2x text-primary"></i>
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

<script>
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');

    const areaSelector = $('#area');
    const areaSelect = $('#area_select');
    const divisionSelector = $('#division');
    const divisionSelect = $('#division_select');

    let divisionRequestId = 0;
    let subdivisionRequestId = 0;

    function hideArea() {
        areaSelector.removeClass('d-inline-block').addClass('d-none');
        areaSelect.empty().append(
            $('<option>', { value: '0', text: 'Choose Sub Division' })
        );
    }

    function chooseDivision(departmentId, preferredDivisionId, preferredAreaId) {
        const currentDivisionRequest = ++divisionRequestId;
        ++subdivisionRequestId;

        hideArea();
        divisionSelector.removeClass('d-inline-block').addClass('d-none');
        divisionSelect.empty().append(
            $('<option>', { value: '0', text: 'Choose Division' })
        );

        if (!departmentId || String(departmentId) === '0') {
            return;
        }

        let divisionsUrl = '{{ route("admin.departmentDivisions.getDivisions", ":id") }}';
        divisionsUrl = divisionsUrl.replace(':id', encodeURIComponent(departmentId));

        $.ajax({
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            method: 'get',
            url: divisionsUrl
        }).done(function (resp) {
            if (currentDivisionRequest !== divisionRequestId) {
                return;
            }

            if (!resp || !Array.isArray(resp.data)) {
                console.error('Invalid response while loading divisions:', resp);
                return;
            }

            if (resp.data.length === 0) {
                return;
            }

            resp.data.forEach(function (division) {
                divisionSelect.append(
                    $('<option>', { value: division.id, text: division.name })
                );
            });

            divisionSelector.removeClass('d-none').addClass('d-inline-block');

            const savedDivisionId = String(preferredDivisionId || '0');
            const hasSavedDivision = savedDivisionId !== '0' &&
                resp.data.some(function (division) {
                    return String(division.id) === savedDivisionId;
                });

            if (hasSavedDivision) {
                divisionSelect.val(savedDivisionId);
                chooseArea(savedDivisionId, preferredAreaId);
            }
        }).fail(function (xhr, status, error) {
            if (currentDivisionRequest === divisionRequestId) {
                console.error('Error loading divisions:', status, error);
            }
        });
    }

    function chooseArea(divisionId, preferredAreaId) {
        const currentSubdivisionRequest = ++subdivisionRequestId;
        hideArea();

        if (!divisionId || String(divisionId) === '0') {
            return;
        }

        let subdivisionsUrl =
            '{{ route("admin.departmentDivisions.getAreasOfADivision", ":id") }}';
        subdivisionsUrl = subdivisionsUrl.replace(
            ':id',
            encodeURIComponent(divisionId)
        );

        $.ajax({
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            method: 'get',
            url: subdivisionsUrl
        }).done(function (resp) {
            if (currentSubdivisionRequest !== subdivisionRequestId ||
                String(divisionSelect.val()) !== String(divisionId)) {
                return;
            }

            if (!resp || !Array.isArray(resp.data)) {
                console.error('Invalid response while loading subdivisions:', resp);
                return;
            }

            if (resp.data.length === 0) {
                return;
            }

            resp.data.forEach(function (subdivision) {
                areaSelect.append(
                    $('<option>', { value: subdivision.id, text: subdivision.name })
                );
            });

            areaSelector.removeClass('d-none').addClass('d-inline-block');

            const savedAreaId = String(preferredAreaId || '0');
            const hasSavedArea = savedAreaId !== '0' &&
                resp.data.some(function (subdivision) {
                    return String(subdivision.id) === savedAreaId;
                });

            if (hasSavedArea) {
                areaSelect.val(savedAreaId);
            }
        }).fail(function (xhr, status, error) {
            if (currentSubdivisionRequest === subdivisionRequestId) {
                console.error('Error loading subdivisions:', status, error);
            }
        });
    }

    $(function () {
        const savedDivisionId = $('#division_val').val();
        const savedAreaId = $('#area_val').val();

        chooseDivision(
            $('#department').val(),
            savedDivisionId,
            savedAreaId
        );
    });
</script>
@endsection