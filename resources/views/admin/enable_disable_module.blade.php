@extends('admin.nav')
@section('css_after')
<style>
    .display-true {
        display: table-row !important;
    }

</style>
@endsection
@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">

<div class="content risk-module-page admin-home admin-access">
    <header class="admin-home-header">
        <div><p class="admin-home-eyebrow">Administration</p><h1>Module access</h1><p>Choose which modules and analysis pages the selected accounts can open.</p></div>
        <div class="admin-user-tools">
            @if($users->count() === 1)
                @include('admin.shared.permission-workspace-nav', ['permissionUser' => $users->first(), 'permissionSection' => 'access'])
            @endif
            <a href="{{ route('admin.viewUsers') }}" class="btn btn-outline-primary"><i class="fa fa-arrow-left" aria-hidden="true"></i> Users</a>
        </div>
    </header>
    <div class="admin-home-panel">
        <div>

            <div>
                @php
                    $ids = implode(',', $selectedAccessUserIds ?? $users->pluck('id')->all());
                @endphp
                <div class="card-header">
                    <h5 style="font-size:15px" class="text-primary">{{$names}}</h5>
                </div>
                @if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
                <div class="table-responsive">
                    <div>
                        <form action="{{ route('admin.submit_enable_disable_module') }}" method="post">
                            {{csrf_field()}}
                            <input type="hidden" name="ids" value="{{ $ids }}">
                            @if($users->count() === 1)
                                <input type="hidden" name="permission_workspace" value="1">
                            @endif
                            <table class="table table-vcenter admin-access-table">
                                <tr style="background-color:#deebf7">
                                    <th style="font-size:12px;background-color:#deebf7">Module</th>
                                    <th style="font-size:12px;background-color:#deebf7">Description</th>
                                    <th style="font-size:12px;background-color:#deebf7">Status</th>
                                </tr>
                                <tr style="background-color:#ededed">
                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:All Modules</span></td>
                                </tr>
                                <tr style="background-color:white">
                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Activate this button to enable all modules simultaneously. Deactivate it to manage individual module access.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="all" id="all" class="custom-control-input" value="all" class="custom-control-input"  {{ $enable_all || (count(explode(',', $ids))) > 1  || $enable_all_condition ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="all"></label>
                                        </div>
                                    </td>
                                </tr>
                                @if(count(explode(',', $ids)) === 1)
                                 <tr style="background-color:#ededed" class="sub-tr d-none">
                                     <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">General</span></td>
                                 </tr>
                                 <tr style="background-color:white" class="sub-tr d-none">
                                     <td><span class="label label-success" style="font-size:12px">Main Dashboard</span></td>
                                     <td><span class="label label-success" style="font-size:11px">Enable/Disable dashboard</span></td>
                                     <td>
                                         <div class="custom-control custom-switch custom-control-success mb-1">
                                             <input type="checkbox" name="dashboard" id="dashboard" class="custom-control-input" value="dashboard" class="custom-control-input"  {{ $enable_dashboard || $enable_all ? 'checked' : ''}}>
                                             <label class="custom-control-label" for="dashboard"></label>
                                         </div>
                                     </td>
                                 </tr>

                                <tr style="background-color:#ededed" class="sub-tr d-none">
                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Customer Complaint</span></td>
                                </tr>

                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaint_all" id="example-sw-custom-success1" class="custom-control-input" value="complaint_all" class="custom-control-input"  {{ $complaint_all_pages || $enable_all ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success1"></label>
                                        </div>
                                    </td>
                                </tr>

                                <tr style="background-color:#ededed" class="sub-tr d-none">

                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Compliance</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="compliance_all" value="compliance_all" id="example-sw-custom-success2" class="custom-control-input"  {{ $compliance_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success2"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="compliance_analysis" value="compliance_analysis" id="example-sw-custom-success3" class="custom-control-input"  {{ $compliance_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success3"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">{{ \App\Services\ContextRegister::MODULE_NAME }}</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="context_all" value="context_all" id="example-sw-custom-success4" class="custom-control-input"  {{ $context_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success4"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">
                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">{{ \App\Services\ContextRegister::CHANGE_LOG_NAME }}</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">
                                    <td><label class="label label-success mb-0" for="change-log-all-pages" style="font-size:12px">All pages</label></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="change_log_all" value="change_log_all" id="change-log-all-pages" class="custom-control-input" {{ $change_log_all_pages || $enable_all ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="change-log-all-pages"><span class="sr-only">Change Management access</span></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">
                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Customer Satisfaction</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="customer_all" value="customer_all" id="example-sw-custom-success5" class="custom-control-input"  {{ $customer_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success5"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="customer_analysis" value="customer_analysis" id="example-sw-custom-success6" class="custom-control-input"  {{ $customer_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success6"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Emergency Response</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="emergency_all" value="emergency_all" id="example-sw-custom-success7" class="custom-control-input"  {{ $emergency_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success7"></label>
                                        </div>
                                    </td>
                                </tr>

                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Enterprise Risk</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="risk_all" value="risk_all" id="example-sw-custom-success8" class="custom-control-input"  {{ $risk_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success8"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="risk_analysis" value="risk_analysis" id="example-sw-custom-success9" class="custom-control-input"  {{ $risk_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success9"></label>
                                        </div>
                                    </td>
                                </tr>

                                <tr style="background-color:white" class="sub-tr d-none">
                                    <td><span style="font-size:12px">Organization AI knowledge</span></td>
                                    <td><span style="font-size:11px">Approve organization context and review AI feedback</span></td>
                                    <td><div class="custom-control custom-switch custom-control-success mb-1"><input type="checkbox" name="risk_ai_knowledge" value="1" id="risk-ai-knowledge-permission" class="custom-control-input" @if(($additionalModuleGrants['manage-risk-ai-knowledge'] ?? false)) checked @endif><label class="custom-control-label" for="risk-ai-knowledge-permission"></label></div></td>
                                </tr>

                                <tr class="sub-tr d-none"><td colspan="3"><strong>Module: Energy Management</strong> · <a href="{{ route('energy.admin') }}">Individual access controls</a></td></tr>
@foreach(\App\Services\EnergyPermissions::all() as $energyGate=>$energyLabel)
<tr class="sub-tr d-none"><td>{{ $energyLabel }}</td><td>Energy Management</td><td><input type="checkbox" name="{{ str_replace('-','_',$energyGate) }}" value="1" aria-label="{{ $energyLabel }}" @if(($additionalModuleGrants[$energyGate] ?? false))checked @endif></td></tr>
@endforeach
<tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Objectives</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="objective_all" value="objective_all" id="example-sw-custom-success10" class="custom-control-input"  {{ $objective_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success10"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Environmental Aspects</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="envi_all" value="envi_all" id="example-sw-custom-success11" class="custom-control-input"  {{ $envi_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success11"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="envi_analysis" value="envi_analysis" id="example-sw-custom-success12" class="custom-control-input"  {{ $envi_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success12"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Opportunity</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">



                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="opportunity_all" value="opportunity_all" id="example-sw-custom-success13" class="custom-control-input"  {{ $opportunity_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success13"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">



                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="opportunity_analysis" value="opportunity_analysis" id="example-sw-custom-success14" class="custom-control-input"  {{ $opportunity_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success14"></label>
                                        </div>
                                    </td>
                                </tr>

                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:HSE Observations</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hse_all" value="hse_all" id="example-sw-custom-success15" class="custom-control-input"  {{ $hse_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success15"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>

                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hse_analysis" value="hse_analysis" id="example-sw-custom-success16" class="custom-control-input"  {{ $hse_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success16"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:NCR & Corrective Actions</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="corrective_all" value="corrective_all" id="example-sw-custom-success17" class="custom-control-input"  {{ $corrective_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success17"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="corrective_analysis" value="corrective_analysis" id="example-sw-custom-success18" class="custom-control-input"  {{ $corrective_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success18"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Health And Safety Risk</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hsr_all" value="hsr_all" id="example-sw-custom-success19" class="custom-control-input"  {{ $hsr_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success19"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Document Management</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="doc_all" value="doc_all" id="example-sw-custom-success20" class="custom-control-input"  {{ $document_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success20"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="doc_analysis" value="doc_analysis" id="example-sw-custom-success21" class="custom-control-input"  {{ $document_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success21"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Audit Management</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="audit_all" value="audit_all" id="example-sw-custom-success22" class="custom-control-input"  {{ $audit_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success22"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="audit_analysis" value="audit_analysis" id="example-sw-custom-success23" class="custom-control-input"  {{ $audit_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success23"></label>
                                        </div>
                                    </td>
                                </tr>

                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Management Review</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="management_all" value="management_all" id="example-sw-custom-success24" class="custom-control-input"  {{ $management_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success24"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="management_analysis" value="management_analysis" id="example-sw-custom-success25" class="custom-control-input"  {{ $management_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success25"></label>
                                        </div>
                                    </td>
                                </tr>

                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Incident Report</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="incident_all" value="incident_all" id="example-sw-custom-success26" class="custom-control-input"  {{ $incident_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success26"></label>
                                        </div>
                                    </td>
                                </tr>

                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:HR</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hr_all" value="hr_all" id="example-sw-custom-success27" class="custom-control-input"  {{ $hr_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success27"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Vendor</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="vendor_all" value="vendor_all" value="trainingcoordinator" id="example-sw-custom-success28" class="custom-control-input"  {{ $vendor_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success28"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="vendor_analysis" value="vendor_analysis" id="example-sw-custom-success29" class="custom-control-input"  {{ $vendor_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success29"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Waste Management</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="waste_all" value="waste_all" id="example-sw-custom-success30" class="custom-control-input"  {{ $waste_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success30"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="waste_analysis" value="waste_analysis" id="example-sw-custom-success31" class="custom-control-input"  {{ $waste_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success31"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Calibration</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="calibration_all" value="calibration_all" id="example-sw-custom-success32" class="custom-control-input" style="position: fixed; left: 600px" {{ $calibration_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success32"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="calibration_analysis" value="calibration_analysis" id="example-sw-custom-success33" class="custom-control-input" style="position: fixed; left: 600px" {{ $calibration_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success33"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Near Miss</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="nearmiss_all" value="nearmiss_all" id="example-sw-custom-success34" class="custom-control-input" style="position: absolute;" {{ $nearmiss_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success34"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="nearmiss_analysis" value="nearmiss_analysis" id="example-sw-custom-success35" class="custom-control-input" style="position: absolute;" {{ $nearmiss_analysis_page || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success35"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Occupational Health</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="occu_all" value="occu_all" id="example-sw-custom-success36" class="custom-control-input"  {{ $occhealth_all_pages || $enable_all ? 'checked' : ''}}>

                                            <label class="custom-control-label" for="example-sw-custom-success36"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">Analysis</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To adjust the view of analysis page</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="occu_analysis" value="occu_analysis" id="example-sw-custom-success37" class="custom-control-input"  {{ $occhealth_all_pages || $enable_all ? 'checked' : '' }}>

                                            <label class="custom-control-label" for="example-sw-custom-success37"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:Maintenance</span></td>

                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="maintenance_all" value="maintenance_all" id="example-sw-custom-success38" class="custom-control-input"  {{ $maintenance_all_pages || $enable_all ? 'checked' : '' }}>

                                            <label class="custom-control-label" for="example-sw-custom-success38"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:#ededed" class="sub-tr d-none">


                                    <td colspan="3"><span class="label label-success font-weight-bold" style="font-size:13px;">Module:e-Learning</span></td>
                                </tr>
                                <tr style="background-color:white" class="sub-tr d-none">


                                    <td><span class="label label-success" style="font-size:12px">All pages</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All pages in the module can be visible</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="elearning_all" value="elearning_all" id="example-sw-custom-success39" class="custom-control-input"  {{ $elearning_all_pages || $enable_all ? 'checked' : '' }}>

                                            <label class="custom-control-label" for="example-sw-custom-success39"></label>
                                        </div>
                                    </td>
                                </tr>
                                @endif

                            </table>
                            <div class="admin-access-toolbar admin-user-tools">
                                <button type="reset" class="btn btn-outline-primary">Reset</button>
                                <button type="submit" class="btn btn-primary" name="submit" value="Update">Save module access</button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>

@endsection
@section('js_after')
<script>
    function init() {
        if (!$('#all').is(':checked')) {
            $('.sub-tr').removeClass('d-none');
            $('.sub-tr').addClass('display-true');
        } else {
            $('.sub-tr').removeClass('display-true');
            $('.sub-tr').addClass('d-none');
        }
    }
    init();
    $('#all').on('click', function() {
        init();
    })

</script>
@endsection
