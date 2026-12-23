@extends('pages.datatables')
@section('content')
<div class="content risk-module-page compliance-workspace compliance-register-page" data-compliance-page="licenses">
<style>
    @media screen and (max-width: 1800px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:34px !important;
        }

      }
        @media screen and (max-width: 1400px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:30px !important;
        }
      }
        @media screen and (max-width: 1200px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:30px !important;
        }
      }
        @media screen and (max-width: 1020px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:30px !important;

        }
      }

        @media screen and (max-width: 900px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:25px !important;
        }
    }
      @media screen and (max-width: 600px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:25px !important;
        }
      }

      @media screen and (max-width: 300px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:30px !important;
        }
      }
        .avatar-dropdown-content{
            margin-left:120%;
        }
        table tr:first-child .avatar-dropdown-content{
            top: 0;
            margin-left:120%;
        }
        table tr:last-child .avatar-dropdown-content{
            top: -170%;
            margin-left:120%;
        }
    .status-warning {
        color: #af6f1e;
        background-color: #fbdece;
        border-color: #fbf4ea;
    }
    .status-red {
        color: #af1e1e;
        background-color: #f8d4d4;
        border-color: #fbeaea;
    }

    .status-blue {
        color: #25499c;
        background-color: #d9e2f6;
        border-color: #d9e2f6;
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
    .scrollable {
        height: 100%;
        overflow-x: scroll;
        overflow-y: scroll;
    }
    #content{
        height:550px !important;
    }
    .disabled-link {
        pointer-events: none;
        color: #999;
        text-decoration: none;
    }

</style>
<link rel="stylesheet" href="{{ asset('css/register_stage.css') }}">
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/plugins/summernote/summernote-bs4.min.js') }}"></script>
<?php
    $data1=[];
    $data2=[];
    ?>
<input type="hidden" value="a1" id="tabselected">
@include('user.compliance.shared.header', ['complianceTab'=>'licenses','complianceTitle'=>'Licences & permits','complianceSubtitle'=>'Review validity, responsible people and renewal requirements.','complianceForm'=>false])
<div class="content" style="width:100%;">
    <div class="block block-rounded" >

        <div class="block-content block-content-full">
@if($renewalFilter??null)
<div class="compliance-record-filter"><strong>{{ ['expired'=>'Expired by expiry date','due30'=>'Due within 30 days','due90'=>'Due within 90 days','missing'=>'Missing / invalid expiry date'][$renewalFilter] }}</strong><span>{{ number_format($data->count()) }} records · As of {{ $renewalAsOf->format('d M Y') }}.</span><a href="{{ route('user.compliance.viewlicensepermit') }}">Clear renewal filter</a></div>
@endif
<p class="compliance-section-intro">Licences and permits linked to your legal requirements. Add a licence or permit from its legal record Actions menu.</p>
            @component('user.compliance.shared.register-toolbar',['registerKind'=>'licenses'])
<nav class="compliance-status-tabs" aria-label="Filter licences and permits by status">
@foreach([''=>'All licences & permits','Active'=>'Active','Near to expiry'=>'Near to expiry','Expired'=>'Expired'] as $value=>$label)
<a data-tone="{{ ['Active'=>'success','Near to expiry'=>'warning','Expired'=>'danger'][$value]??'neutral' }}" href="{{ $value?route('user.compliance.viewlicensepermit',['type'=>$value]):route('user.compliance.viewlicensepermit') }}" @if((request()->route('type')??'')===$value)aria-current="page"@endif>{{ $label }} <span>{{ $value?($licenseCounts[$value]??0):array_sum($licenseCounts??[]) }}</span></a>
@endforeach
</nav>
@endcomponent
<div class="scrollable table-responsive" id="content">


                <table class="table table-bordered table-striped table-vcenter js-dataTable-full" id="tabledata" data-length-menu="[10,25,50,100]">

                    <thead style="position: sticky; top: 0;z-index:5;background-color:#ffffff;">
                        <tr>
                            <th scope="col" class="text-center" style="font-size:10px;width:5%;text-transform:capitalize;">
                                <span style="position:relative;top:2px;font-weight:600;">Slno</span>
                            </th>
                            <th scope="col" class="text-center" style="font-size:10px;width:5%;text-transform:capitalize;">
                                <span style="position:relative;top:2px;font-weight:600;">ID</span>
                            </th>
                            <th scope="col" class="text-center" style="font-size:10px;width:20%;text-transform:capitalize;">
                                <span style="position:relative;top:2px;font-weight:600;">License/Permit Name</span>
                            </th>
                            <th scope="col" class="text-center" style="font-size:10px;width:10%;text-transform:capitalize;">
                                <span style="position:relative;top:2px;font-weight:600;">License Number</span>
                            </th>
                            <th scope="col" class="text-center" style="font-size:10px;text-transform:capitalize;width:5%;">
                                Owner
                            </th>
                            <th scope="col" class="text-center" style="width:25%;text-transform:capitalize;font-size:10px;"><span style="position:relative;top:2px;font-weight:600;">Responsible Person</span></th>
                            <th scope="col" class="text-center" style="width:10%;text-transform:capitalize;font-size:10px;"><span style="position:relative;top:2px;font-weight:600;">Expiry Date</span></th>
                            <th scope="col" class="text-center" style="width:10%;text-transform:capitalize;font-size:10px;"><span style="position:relative;top:2px;font-weight:600;">Status</span></th>
                            <th scope="col" class="text-center" style="font-size:10px;width:5%;text-transform:capitalize;">
                                <span style="position:relative;top:2px;font-weight:600;">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no=0; $today = Date("Y-m-d"); ?>
                    @foreach($data as $d)
                    <tr data-compliance-id="{{ $d->id }}">
                        <td class="text-center" style="font-size:10px;">{{++$no}}</td>
                        <td class="text-center" style="font-size:10px;">{{ $d->compliance_auth_id }}</td>
                        <td class="compliance-table-title text-center" style="font-size:10px;">{{ $d->name }}</td>
                        <td class="text-center" style="font-size:10px;">{{ $d->licensenumber }}</td>
                        <td>
                            @php
                                $responsibles = explode(',',$d->responsible);
                                $first_responsible = $licencePeople->get((int) $responsibles[0]);
                            @endphp
                            <div class="main-img-aud-container">
                                @if($first_responsible)
                                    <img src="{{($first_responsible->profile_picture && File::exists(public_path('/storage/profile/'.$first_responsible->profile_picture))) ? asset('storage/profile/'.$first_responsible->profile_picture) : asset('/images/avatar10.jpg')}}" class="avatar" title="{{$first_responsible->name}}"/> @include('shared.people.badges', ['badgeEmployeeId' => $first_responsible->id])
                                    @if(count($responsibles) > 1)
                                    <div class="top-right">
                                        <div class="avatar-dropdown">
                                            <div style="top:2px;" class="avatar-dot text-center">+{{count($responsibles) - 1}} </div>
                                            <div class="avatar-dropdown-content">
                                                @foreach($responsibles as $responsible_arr)
                                                    @if($responsible_arr!=$first_responsible->id)
                                                        @php $responsible_lists = $licencePeople->get((int) $responsible_arr); @endphp
                                                        @if($responsible_lists)
                                                            <a href="#">
                                                                <div class="row">
                                                                    <div class="col-md-3">
                                                                        <img style="margin-bottom:5px;" src="{{($responsible_lists->profile_picture && File::exists(public_path('/storage/profile/'.$responsible_lists->profile_picture))) ? asset('storage/profile/'.$responsible_lists->profile_picture) : asset('/images/avatar10.jpg')}}" class="avatar" title="{{$responsible_lists->name}}"/> @include('shared.people.badges', ['badgeEmployeeId' => $responsible_lists->id])
                                                                    </div>
                                                                    <div class="col-md-9 text-left">
                                                                        <span style="top: 50%;position: absolute;vertical-align:middle;margin-top:-1em;">{{ucfirst($responsible_lists->name)}}</span>
                                                                    </div>
                                                                </div>
                                                            </a>
                                                        @endif
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @endif
                            </div>
                        </td>
                        <td style="font-size:10px;" class="text-center">
                            @php
                                $responsibles = explode(',',$d->responsible);
                            @endphp
                            @foreach($responsibles as $res)
                                @php $r = optional($licencePeople->get((int) $res))->name; @endphp
                            <em class="text-muted " style="font-size:10px;">{{ $r ? ucwords($r) : '' }},</em>
                            @endforeach
                        </td>
                        <td style="font-size:10px;" class="text-center">
                            @php
                                $expiry = $expiryDetails[$d->id] ?? null;
                            @endphp
                            <em class="text-muted" style="font-size:10px;">{{ optional($expiry['date'] ?? null)->format('d-m-Y') ?? 'No valid expiry date' }}</em>
                        </td>
                        <td style="font-size:13px;" class="text-center">
                            @if(($renewalFilter ?? null) && $expiry)
                                <span class="status {{ $expiry['days'] === null ? 'status-gray' : ($expiry['days'] < 0 ? 'status-red' : 'status-warning') }}">{{ $expiry['label'] }}</span>
                            @elseif($d->status == 'Expired')
                            <span class="status status-red">Expired</span>
                            @elseif($d->status == 'Active')
                            <span class="status status-blue">Active</span>
                            @elseif($d->status === 'Near to expiry')
                            <span class="status status-warning">Near to expiry</span>
                            @else
                            <span class="status status-gray">{{ $d->status?:'Not recorded' }}</span>
                            @endif
                        </td>
                        <td>
                                <div class="btn-group m-auto d-flex justify-content-center">
                                    <a href="#" class="btn btn-sm btn-alt-primary" data-toggle="dropdown" data-placement="top" title="Actions" id="drop{{$d->id}}">
                                        <i class="fa fa-fw fa-ellipsis-v" style="font-size:12px;cursor:pointer"></i>
                                    </a>
                                    @php $addby = optional($licencePeople->get((int) $d->postedby))->email; @endphp
                                    <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $d->id }}">
                                        @if(Gate::allows('edit-compliance') || in_array(Auth::user()->email, $coordinatorsArray) || Auth::user()->email === $addby)
                                        <a href="{{route('user.compliance.editlicensepermit',['id' => $d->id])}}" class="dropdown-item" style="font-size:10px;">
                                            <i class="fa fa-1x fa-edit" style="color:grey;font-size:10px;"></i><span class="ml-1">Edit</span>
                                        </a>
                                        @else
                                        <a class="dropdown-item disabled-link" style="font-size:10px;">
                                            <i class="fa fa-1x fa-edit" style="font-size:10px;"></i><span class="ml-1">Edit</span>
                                        </a>
                                        @endif
                                        @if(Gate::allows('delete-compliance') || in_array(Auth::user()->email, $coordinatorsArray) || Auth::user()->email === $addby)
                                        <a href="#" style="font-size:10px" class="dropdown-item" onclick="deletelicense('{{$d->id}}')">
                                            <i class="fas fa-1x fa-trash" style="color:red;font-size:10px;"></i><span class="ml-1">Delete</span>
                                        </a>
                                        @else
                                        <a style="font-size:10px" class="dropdown-item disabled-link">
                                            <i class="fas fa-1x fa-trash" style="font-size:10px;"></i><span class="ml-1">Delete</span>
                                        </a>
                                        @endif
                                        <a href="{{route('user.compliance.renewlicensepermit',['id' => $d->id])}}" class="dropdown-item" style="font-size:10px;">
                                            <i class="fa fa-1x fa-sync" style="color:grey;font-size:10px;"></i><span class="ml-1">Renew License</span>
                                        </a>
                                    </div>
                                    <a href="#" class="btn btn-sm btn-alt-primary" data-id="{{ $d->id }}" data-toggle="tooltip" data-placement="top" title="View" onclick="event.preventDefault(); ViewBtn({{$d->id}})">
                                        <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer"></i>
                                    </a>
                                    <!-- Button trigger modal -->
                                    <button type="button" class="btn btn-sm btn-alt-primary" data-toggle="tooltip" data-target="#exampleModal{{$d->id}}" data-placement="top" title="View Attachments" onclick="ViewBtn1({{$d->id}})"><i class="fas fa-paperclip" style="font-size:10px;cursor:pointer"></i></button>
                                    <!-- Modal -->
                                    <div class="modal fade risk-quick-view" id="exampleModal{{ $d->id }}" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="licence-files-{{ $d->id }}"><div class="modal-dialog modal-lg"><div class="modal-content"><header class="modal-header"><h2 class="modal-title" id="licence-files-{{ $d->id }}">Attachments · {{ $d->name }}</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close attachments">×</button></header><div class="modal-body rq-body">@include('user.compliance.shared.licence-files',['licence'=>$d,'removable'=>false])</div><footer class="modal-footer rq-footer"><button type="button" class="btn rq-button" data-dismiss="modal">Close</button></footer></div></div></div>
                                </div>
                                @include('user.compliance.shared.licence-preview',['d'=>$d])
</td></tr>
@endforeach
</tbody></table></div>
        </div>
    </div>
    <!-- END Dynamic Table Full -->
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
                            <a class="block block-rounded block-link-shadow bg-body" href="/user/compliancemgmt">
                                <div class="block-content text-center">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        <br />
                                        Register
                                    </p>
                                </div>
                            </a>
                            <!-- END Products -->
                        </div>
                        <div class="col-6">
                            <!-- Sales -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/compliance/myactions">
                                <div class="block-content text-center">
                                    <i class="fas fa-clone fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        <br>My Actions
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>
                        <div class="col-6">
                            <!-- Payments -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/compliance/companalysis'>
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
<!-- Ends App Model -->

</div>
@endsection
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
<script>
    function showLicenceModal(selector) {
        const trigger=document.activeElement;
        if ($.fn.tooltip) $(trigger).tooltip('hide');
        $(selector).appendTo('.compliance-workspace').one('hidden.bs.modal',function(){if(trigger)trigger.focus();}).modal('show');
    }
    function ViewBtn(id) { showLicenceModal('#viewModal' + id); }
    function ViewBtn1(id) { showLicenceModal('#exampleModal' + id); }
</script>
<script>
    function deletelicense(id) {
        if (confirm('Are you sure you want to delete this?')) {
            $.ajax({
                type: 'POST',
                url: "{{ route('user.compliance.deletelicensepermit') }}",
                data: {
                    id: id,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    if(response.status == 200)
                    {
                        window.location.reload();
                    }
                    else if(response.status==404){
                        alert('License/Permit has not been deleted successfully.')
                    }
                },
                error: function(error) {
                    // Handle error, e.g., show an error message
                    alert('License/Permit has not been deleted successfully.')
                }
            });
        }
    }
</script>