@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.multiselect')
@section('content')
@include('shared.forms.risk-assets')

<!-- Page Content -->
<div class="content risk-form-page risk-form-shell risk-module-page">
    @include('shared.forms.risk-page-header', ['formTitle' => 'Change risk owners', 'formDescription' => 'Assign the people accountable for monitoring and responding to this risk.'])
    <!-- Horizontal -->
    @include('shared.forms.submission-errors')
        <div class="block block-rounded">

        <div class="block-content block-content-full">
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12">
                    <!-- Form Horizontal - Default Style -->
                    <form class="risk-module-form mb-5" enctype="multipart/form-data" action="{{route('risk.updateriskowner')}}" method="post" files="true">
                        {{csrf_field()}}
                        <input type="hidden" name="id" value="{{$data->Rid}}">
                        @if(Session::has('msg'))
                            <div class="alert alert-primary">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                        @endif
                        <h2 class="rf-section-title"><i class="fa fa-user-shield" aria-hidden="true"></i> Ownership & accountability</h2>
                        <p class="text-muted">Select the responsible department and the people who will monitor and respond to this risk.</p>
                        <div class="row">
                            <div class="form-group col-lg-4 col-md-6 col-sm-12">
                                <label class="col-form-label text-sm" for="riskid">Risk ID</label>
                                <div>
                                    <input type="text" class="form-control text-sm" id="riskid" name="riskid" value="{{$data->grp_id}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-lg-4 col-md-6 col-sm-12">
                                <label class="col-form-label text-sm" for="risk_group">Risk Group</label>
                                <div>
                                    <input type="text" class="form-control text-sm" id="risk_group" name="risk_group" value="{{$data->riskgroup}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-lg-4 col-md-6 col-sm-12">
                                <label class="col-form-label text-sm" for="riskname">Risk Name</label>
                                <div>
                                    <input type="text" class="form-control text-sm" id="riskname" name="riskname" value="{{$data->riskname}}" readonly>
                                </div>
                            </div>

                            <div class="form-group col-lg-4 col-md-6 col-sm-12">
                                <label class="col-form-label text-sm" for="riskarea">Department<span class="text-danger">*</span></label>
                                <select class="form-control text-sm js-select2 {{ $data->division ? 'selectedRiskArea' : '' }}" name="riskarea" id="riskarea" data-division="{{ $data->division ? $data->division->id : '' }}" data-area="{{ $data->area ? $data->area->id : ''}}" required placeholder="Department">
                                    <option value="">Choose Department</option></br>
                                    @if(count($departments)> 0 )
                                    @foreach($departments as $value)
                                    <option value="{{$value->id}}" {{ $value->id == $data->riskarea ? 'selected' : ''}}> {{ $value->departmentname }}</option></br>

                                    @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="form-group col-lg-4 col-md-6 col-sm-12 d-none" id="division">
                                <label class="col-form-label text-sm" for="division_select">Division</label>
                                <div>
                                    <select disabled class="form-control js-select2 text-sm {{ $data->area ? 'selectedDivision' : '' }}" id="division_select" name="division" placeholder="Division" style="width:100%;">
                                        <option value="0">Choose Division</option></br>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-lg-4 col-md-6 col-sm-12 d-none" id="area">
                                <label class="col-form-label text-sm" for="area_select">Subdivision</label>
                                <div>
                                    <select class="form-control js-select2 text-sm" id="area_select" name="area" placeholder="Sub Division" style="width:100%;" disabled>
                                        <option value="0">Choose Sub Division</option></br>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-lg-4 col-md-6 col-sm-12">
                                <label class="col-form-label text-sm" for="riskowner">Risk owners<span class="text-danger">*</span></label>
                                <div >
                                    <select data-people-select class="js-select2 form-control text-sm" name="riskowner[]" id="riskowner" multiple required="true" data-placeholder="Choose risk owners">
                                        @php
                                        $riskownersemails = explode(',',$data->risk_owner);
                                        @endphp
                                        @if(count($users)>0)
                                        @foreach($users as $user)
                                        <option value="{{$user->id}}" style="font-size:13px;" {{ (collect($riskownersemails)->contains($user->email)) ? 'selected':'' }}> {{$user->name}}</option>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="risk-form-actions">
                            <div>
                                <a class="btn btn-secondary" href="{{ route('risk.detail', $data->Rid) }}">Cancel</a>
                                <button type="submit" class="btn btn-primary" style="font-size:13px;" onclick="return confirm('Do you want to proceed ? ')">Save owners</button>
                            </div>
                        </div>
                    </form>
                    <!-- END Form Horizontal - Default Style -->

                </div>
            </div>
        </div>
    </div>
    <!-- END Horizontal -->

    <!-- Apps Modal -->
    <!-- Opens from the modal toggle button in the header -->
    @include('shared.forms.risk-navigation-modal')
</div>

@endsection

@section('js_after')
<script>
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');

</script>
@endsection
