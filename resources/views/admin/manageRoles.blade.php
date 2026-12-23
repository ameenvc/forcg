@extends('admin.nav')
@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
<style>
    .empty-avatar {
        border: 2px solid #e1e6e9;
    }
    .not-found-module {
        display: none;
    }
</style>
<div class="content risk-module-page admin-home admin-access admin-permissions">
    <header class="admin-home-header">
        <div><p class="admin-home-eyebrow">Administration</p><h1>User permissions</h1><p>Choose what this user can do within each module, such as edit, review, or approve records.</p></div>
        <div class="admin-user-tools">
            <a href="{{ route('admin.viewUsers') }}" class="btn btn-outline-primary"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back to users</a>
        </div>
    </header>
    <div class="admin-home-panel">
        <div>

            <div>
                @php($u = $users->first())
                <form class="permission-account-picker" id="permission-account-picker" method="get" action="{{ url('/admin/manageRoles') }}">
                    <label for="permission-account">Switch user</label>
                    <div class="permission-account-controls">
                        <select data-people-select class="form-control" id="permission-account" name="val" required>
                            @foreach($permissionAccounts ?? $users as $account)
                                <option value="{{ $account->id }}" {{ $account->id === $u->id ? 'selected' : '' }}>{{ $account->name }} · {{ $account->email }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline-primary" type="submit"><i class="fa fa-user" aria-hidden="true"></i> Load permissions</button>
                    </div>
                </form>
                <div class="admin-access-account">
                    <img src="{{ $u->avatar_path }}" alt="" width="38" height="38"> @include('shared.people.badges', ['badgeEmployeeId' => $u->id])
                    <div><h2>{{ $u->name }}</h2><p>{{ $u->email }}</p></div>
                    <div class="permission-account-actions">
                        @include('admin.shared.permission-workspace-nav', ['permissionUser' => $u, 'permissionSection' => 'workflow'])
                        <div class="permission-summary" aria-live="polite"><strong id="permission-granted-count"></strong><span id="permission-result-count"></span><span id="permission-pending-count" hidden></span></div>
                    </div>
                </div>
                <div class="permission-workspace">
                    <div>
                        @if($energyRolesReady)
                            <form id="energy-role-form" action="{{ route('energy.admin.save') }}" method="post">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $u->id }}">
                                <input type="hidden" name="return_to_roles" value="1">
                            </form>
                        @endif
                        @if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
                        @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
                        <form action="{{ url('/admin/manageroles')}}" method="post">
                            {{csrf_field()}}
                            <input type="hidden" name="email" value="{{ $u->email }}">
                            <input type="hidden" name="user_id" value="{{ $u->id }}">
                            <input type="hidden" name="permission_workspace" value="1">
                            <div class="admin-access-toolbar">
                                <label for="module">Module
                                    <select class="form-control" name="module" id="module">
                                        <option value="">All modules</option>
                                        @foreach($modulenames as $key => $value)
                                            <option value="{{ $key }}" @if(request('module') === $key) selected @endif>{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label for="permission-search">Search permissions
                                    <input id="permission-search" type="search" class="form-control" placeholder="Search permission or description…">
                                </label>
                                <label for="permission-status">Access status
                                    <select id="permission-status" class="form-control">
                                        <option value="">Any status</option>
                                        <option value="granted">Granted</option>
                                        <option value="ungranted">Not granted</option>
                                    </select>
                                </label>
                                <div id="standard-role-actions" class="admin-user-tools">
                                    <button type="reset" class="btn btn-outline-primary"><i class="fa fa-undo" aria-hidden="true"></i> Reset form</button>
                                    <button type="submit" class="btn btn-primary" name="submit" value="Update"><i class="fa fa-save" aria-hidden="true"></i> Save permissions</button>
                                </div>
                            </div>
                            <div class="table-responsive" role="region" aria-label="Permissions by module" tabindex="0">
                            <table class="table table-vcenter admin-access-table">
                                <thead><tr>
                                    <th scope="col" class="permission-number" aria-label="Serial number">No.</th>
                                    <th scope="col">Permission</th>
                                    <th scope="col">Allowed actions</th>
                                    <th scope="col">Access status</th>
                                </tr></thead>
                                <tbody>
                                @php($permissionNumber = 0)
                                @if($model->complaintmanagement==1)
                                <tr style="background-color:#ededed" class="complaintmanagement-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Customer Complaint</span></td>

                                </tr>
                                <tr style="background-color:white" class="complaintmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Complaint Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review submitted customer complaints from the complaint register.</span></td>
                                    <td>
                                        @if(count($Complaintreviewer)>0)
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaintreviewer" id="example-sw-custom-success2" class="custom-control-input" value="complaintreviewer"  checked>
                                            <label class="custom-control-label" for="example-sw-custom-success2"></label>
                                        </div>
                                        @else
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaintreviewer" id="example-sw-custom-success2" class="custom-control-input" value="complaintreviewer" >
                                            <label class="custom-control-label" for="example-sw-custom-success2"></label>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="complaintmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Complaint Registrant</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Create a complaint record for feedback received from a customer.</span></td>
                                    <td>
                                        @if(count($Complaintregister)>0)
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaintregister" id="example-sw-custom-success3" class="custom-control-input" value="complaintregister"  checked>
                                            <label class="custom-control-label" for="example-sw-custom-success3"></label>
                                        </div>
                                        @else
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaintregister" id="example-sw-custom-success3" class="custom-control-input" value="complaintregister" >
                                            <label class="custom-control-label" for="example-sw-custom-success3"></label>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="complaintmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Get Complaint Notification</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Receive a notification when a new customer complaint is registered.</span></td>
                                    <td>
                                        @if(count($Notifier)>0)
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="notification" value="notification" id="example-sw-custom-success4" class="custom-control-input"  checked>
                                            <label class="custom-control-label" for="example-sw-custom-success4"></label>
                                        </div>
                                        @else
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="notification" value="notification" id="example-sw-custom-success4" class="custom-control-input" >
                                            <label class="custom-control-label" for="example-sw-custom-success4"></label>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="complaintmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete customer complaint records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaintDelete" value="complaintDelete" id="example-sw-custom-success5" class="custom-control-input"  {{ $complaint_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success5"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="complaintmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update customer complaint records when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaintEdit" value="complaintEdit" id="example-sw-custom-success6" class="custom-control-input"  {{ $complaint_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success6"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="complaintmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Responsibility Change</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Reassign the person responsible for a record in Customer Complaint.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complaintRC" value="complaintRC" id="example-sw-custom-success110" class="custom-control-input"  {{ $complaint_RC ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success110"></label>
                                        </div>
                                    </td>
                                </tr>
                                @endif
                                @if($model->compliance==1)
                                <tr style="background-color:#ededed" class="compliance-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Compliance</span></td>

                                </tr>
                                <tr style="background-color:white" class="compliance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Legal Coordinator</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review legal requirements, change their register visibility, record compliance evaluations, and reassign responsibility.</span></td>
                                    <td>
                                        @if(count($Legalcoordinator)>0)
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="legalcoordinator" value="legalcoordinator" id="example-sw-custom-success15" class="custom-control-input"  checked>
                                            <label class="custom-control-label" for="example-sw-custom-success15"></label>
                                        </div>
                                        @else
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="legalcoordinator" value="legalcoordinator" id="example-sw-custom-success15" class="custom-control-input" >
                                            <label class="custom-control-label" for="example-sw-custom-success15"></label>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                                {{-- <tr style="background-color:white" class="compliance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Evaluate compliance Status</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Record the compliance evaluation for a legal requirement.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complianceEvaluate" value="complianceEvaluate" id="example-sw-custom-success80" class="custom-control-input"  {{ $compliance_evaluate_status ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="example-sw-custom-success80"></label>
                                        </div>
                                    </td>
                                </tr> --}}
                                {{-- <tr style="background-color:white" class="compliance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Change legal responsibility</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Assign a different person to manage a legal requirement.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complianceChangeResp" value="complianceChangeResp" id="example-sw-custom-success81" class="custom-control-input"  {{ $compliance_change_resp ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="example-sw-custom-success81"></label>
                                        </div>
                                    </td>
                                </tr> --}}

                                <tr style="background-color:white" class="compliance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete legal requirements through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="complianceDelete" value="complianceDelete" id="example-sw-custom-success16" class="custom-control-input"  {{ $compliance_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success16"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="compliance-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update legal requirements when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="complianceEdit" value="complianceEdit" id="example-sw-custom-success17" class="custom-control-input"  {{ $compliance_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success17"></label>
                                            </div>
                                        </td>
                                </tr>
                                @endif
                                @if($model->riskmanagement==1)
                                <tr style="background-color:#ededed" class="riskmanagement-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Enterprise Risk</span></td>

                                </tr>
                                <tr style="background-color:white" class="riskmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Risk Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Perform the initial review of a newly submitted enterprise risk.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="riskreviewer" value="riskreviewer" id="example-sw-custom-success10" class="custom-control-input"  {{ count($Riskreviewer)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success10"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="riskmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Escalate Risk Email Receiver</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Receive an email when someone escalates an enterprise risk.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="escalate" value="escalate" id="example-sw-custom-success11" class="custom-control-input"  {{ count($Escalateriskreceiver)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success11"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="riskmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Escalate Risk Button Access</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Escalate an enterprise risk for review through the risk register.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="escalateaccess" value="escalateaccess" id="example-sw-custom-success102" class="custom-control-input"  {{ $risk_escalate_access ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success102"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="riskmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Archive and restore risks</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Move risks out of the active register or restore them from Archived risks.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="deleteRisk" value="deleteRisk" id="example-sw-custom-success12" class="custom-control-input"  {{ $risk_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success12"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="riskmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update enterprise risk entries when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="editRisk" value="editRisk" id="example-sw-custom-success13" class="custom-control-input"  {{ $risk_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success13"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="riskmanagement-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Change Risk Owner</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Reassign an enterprise risk to another owner.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="changeriskowner" value="changeriskowner" id="example-sw-custom-success92" class="custom-control-input"  {{ $risk_changeowner ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success92"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif

                                @if($model->objectives==1)
                                <tr style="background-color:#ededed" class="objectives-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Objectives</span></td>

                                </tr>
                                <tr style="background-color:white" class="objectives-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Objectives Approver</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Update an objective’s description before approval and record the approval decision.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="objapprover" value="objapprover" id="example-sw-custom-success14" class="custom-control-input"  {{ $objapprover ?'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success14"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="objectives-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Objectives Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review a submitted objective and update its description before completing the review.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="objreviewer" value="objreviewer" id="example-sw-custom-success18" class="custom-control-input"  {{ $objreviewer ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success18"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="objectives-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete objective records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="objectiveDelete" value="objectiveDelete" id="example-sw-custom-success19" class="custom-control-input"  {{ $objective_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success19"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="objectives-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update objective records when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="objectiveEdit" value="objectiveEdit" id="example-sw-custom-success20" class="custom-control-input"  {{ $objective_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success20"></label>
                                            </div>
                                        </td>
                                    </tr>
                                <tr style="background-color:white" class="objectives-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Change Responsible Person</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Reassign an objective to another person responsible for delivering it.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="objective_change_res_person" value="objective_change_res_person" id="example-sw-custom-success101" class="custom-control-input"  {{ $objective_change_resp_person ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success101"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="objectives-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Change Reviewer and Approver</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Change who reviews or approves an objective.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="objective_change_rev_app" value="objective_change_rev_app" id="example-sw-custom-success109" class="custom-control-input"  {{ $objective_change_rev_approver ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success109"></label>
                                        </div>
                                    </td>
                                </tr>
                                @endif
                                @if($model->enviaspects==1)
                                <tr style="background-color:#ededed" class="enviaspects-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Environmental Aspects</span></td>

                                </tr>
                                <tr style="background-color:white" class="enviaspects-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Environmental Aspects Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Perform the initial review of a newly submitted environmental aspect.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="envireviewer" value="envireviewer" id="example-sw-custom-success21" class="custom-control-input"  {{ count($envireviewer)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success21"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="enviaspects-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Periodic Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review records during scheduled environmental aspect reviews.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="env_secondary_review" value="env_secondary_review" id="example-sw-custom-success97" class="custom-control-input"  {{ $enviaspect_secondary_review ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success97"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="enviaspects-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete environmental aspect entries through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="enviDelete" value="enviDelete" id="example-sw-custom-success22" class="custom-control-input"  {{ $enviaspect_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success22"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="enviaspects-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update environmental aspect entries when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="enviEdit" value="enviEdit" id="example-sw-custom-success23" class="custom-control-input"  {{ $enviaspect_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success23"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->opportunity==1)
                                <tr style="background-color:#ededed" class="opportunity-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Opportunity</span></td>

                                </tr>
                                <tr style="background-color:white" class="opportunity-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Opportunity Approver</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Record the approval decision for a submitted opportunity.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="opportunityapprover" value="opportunityapprover" id="example-sw-custom-success24approver" class="custom-control-input"  {{ count($Opportunityapprover)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success24approver"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="opportunity-module module-wrap">

                                    <td class="permission-number">{{ ++$permissionNumber }}</td>

                                    <td><span class="label label-success" style="font-size:12px">Closure Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review an opportunity at closure and record the closure decision.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="closurereviewer" value="closurereviewer" id="example-sw-custom-success24" class="custom-control-input"  {{ count($Closurereviewer)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success24"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="opportunity-module module-wrap">

                                    <td class="permission-number">{{ ++$permissionNumber }}</td>

                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete opportunity entries through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="opportunityDelete" value="opportunityDelete" id="example-sw-custom-success25" class="custom-control-input"  {{ $opportunity_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success25"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="opportunity-module module-wrap">

                                    <td class="permission-number">{{ ++$permissionNumber }}</td>

                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update opportunity entries when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="opportunityEdit" value="opportunityEdit" id="example-sw-custom-success26" class="custom-control-input"  {{ $opportunity_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success26"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="opportunity-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Responsibility Change</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Reassign the person responsible for a record in Opportunity.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="opportunityRC" value="opportunityRC" id="example-sw-custom-success91" class="custom-control-input"  {{ $opportunity_RC ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success91"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                <tr style="background-color:#ededed" class="hse-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">HSE Observations</span></td>

                                </tr>
                                <tr style="background-color:white" class="hse-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">HSE Observation Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To make initial review of any added issue in ‘HSE Observation’ module; To review proposed actions; to close issue if the implementation status shown as 100 %</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hse" value="hse" id="example-sw-custom-success27" class="custom-control-input"  {{ $hse ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success27"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="hse-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete HSE observations through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hseDelete" value="hseDelete" id="example-sw-custom-success28" class="custom-control-input"  {{ $hse_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success28"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="hse-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update HSE observations when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hseEdit" value="hseEdit" id="example-sw-custom-success29" class="custom-control-input"  {{ $hse_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success29"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="hse-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Responsibility Change</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Reassign the person responsible for a record in HSE Observations.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="hseRC" value="hseRC" id="example-sw-custom-success72" class="custom-control-input"  {{ $hse_RC ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success72"></label>
                                            </div>
                                        </td>
                                    </tr>
                                <tr style="background-color:#ededed" class="correctiveaction-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">NCR & Corrective Actions</span></td>

                                </tr>
                                <tr style="background-color:white" class="correctiveaction-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Issue Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To make initial review of any added issue in ‘NCR & Corrective Actions’ module; To review proposed actions; to close issue if the implementation status shown as 100 %</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="issuereviewer" value="issuereviewer" id="example-sw-custom-success30" class="custom-control-input"  {{ count($Issuereviewer)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success30"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="correctiveaction-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete nonconformity and corrective action records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="correctiveDelete" value="correctiveDelete" id="example-sw-custom-success31" class="custom-control-input"  {{ $corrective_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success31"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="correctiveaction-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update nonconformity and corrective action records when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="correctiveEdit" value="correctiveEdit" id="example-sw-custom-success32" class="custom-control-input"  {{ $corrective_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success32"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="correctiveaction-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Responsibility Change</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Reassign the person responsible for a record in NCR & Corrective Actions.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="correctiveRC" value="correctiveRC" id="example-sw-custom-success71" class="custom-control-input"  {{ $corrective_RC ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success71"></label>
                                        </div>
                                    </td>
                                </tr>
                                @foreach(['corrective-add-attachment' => 'Add NCR attachment', 'corrective-change-investigation-team' => 'Change NCR investigation team'] as $grant => $label)
                                    <tr class="correctiveaction-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><label for="{{ $grant }}">{{ $label }}</label></td>
                                        <td>Allow this action on eligible NCRs.</td>
                                        <td><div class="custom-control custom-switch custom-control-success">
                                            <input type="checkbox" class="custom-control-input" id="{{ $grant }}" name="{{ $grant }}" value="1"
                                                   {{ in_array($grant, $correctiveIndependentGrants ?? [], true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="{{ $grant }}"><span class="sr-only">{{ $label }}</span></label>
                                        </div></td>
                                    </tr>
                                @endforeach
                                @if($model->ohsrisk==1)
                                <tr style="background-color:#ededed" class="ohsrisk-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Health And Safety Risk</span></td>

                                </tr>
                                <tr style="background-color:white" class="ohsrisk-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Health and Safety In-Charge</span></td>
                                    <td><span class="label label-success" style="font-size:11px">All health & Safety related privileges</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="health_safety" value="health_safety" id="example-sw-custom-success33" class="custom-control-input"  {{ count($Health_Safety)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success33"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="ohsrisk-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Periodic Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review risk assessments during scheduled health and safety reviews.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="ohs_secondary_review" value="ohs_secondary_review" id="example-sw-custom-success95" class="custom-control-input"  {{ $ohs_secondary_review ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success95"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="ohsrisk-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete health and safety risk entries through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="healthDelete" value="healthDelete" id="example-sw-custom-success34" class="custom-control-input"  {{ $health_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success34"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="ohsrisk-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update health and safety risk entries when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="healthEdit" value="healthEdit" id="example-sw-custom-success35" class="custom-control-input"  {{ $health_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success35"></label>
                                        </div>
                                    </td>
                                </tr>
                                @endif
                                @if($model->documentmanagement==1)
                                <tr style="background-color:#ededed" class="documentmanagement-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Document Management</span></td>
                                </tr>
                                <tr style="background-color:white" class="documentmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Document Controller</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Approve requests to add, change, or delete documents. Add or delete documents directly in Document Explorer.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="doccontroller" value="doccontroller" id="example-sw-custom-success36" class="custom-control-input"  {{ count($Doccontroller)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success36"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="documentmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete document records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="docDelete" value="docDelete" id="example-sw-custom-success37" class="custom-control-input"  {{ $doc_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success37"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="documentmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update document records when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="docEdit" value="docEdit" id="example-sw-custom-success38" class="custom-control-input"  {{ $doc_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success38"></label>
                                        </div>
                                    </td>
                                </tr>
                                @endif
                                @if($model->auditmanagement==1)
                                <tr style="background-color:#ededed" class="auditmanagement-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Audit Management</span></td>

                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Auditor</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To add any issue in ‘Audit Management’ module; To review proposed actions; to close issue if the implementation status updated as 100 %</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="internalaudit" value="internalaudit" id="example-sw-custom-success39" class="custom-control-input"  {{ count($Internalaudit)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success39"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete audit records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="auditDelete" value="auditDelete" id="example-sw-custom-success40" class="custom-control-input"  {{ $audit_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success40"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update audit records when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="auditEdit" value="auditEdit" id="example-sw-custom-success41" class="custom-control-input"  {{ $audit_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success41"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Responsibility Change</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Reassign the person responsible for a record in Audit Management.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="auditRC" value="auditRC" id="example-sw-custom-success70" class="custom-control-input"  {{ $audit_RC ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success70"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Checklist Name Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Rename an audit checklist.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="audit_checklist_edit" value="audit_checklist_edit" id="example-sw-custom-success76" class="custom-control-input"  {{ $audit_checklist_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success76"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Checklist Name Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Remove an audit checklist through its delete action.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="audit_checklist_delete" value="audit_checklist_delete" id="example-sw-custom-success77" class="custom-control-input"  {{ $audit_checklist_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success77"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Checklist Record Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Update individual records within an audit checklist.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="audit_checklist_records_edit" value="audit_checklist_records_edit" id="example-sw-custom-success78" class="custom-control-input"  {{ $audit_checklist_records_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success78"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="auditmanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Approve Checklist</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Approve a submitted audit checklist.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="audit_checklist_records_approve" value="audit_checklist_records_approve" id="example-sw-custom-success99" class="custom-control-input"  {{ $audit_checklist_records_approve ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success99"></label>
                                        </div>
                                    </td>
                                </tr>
                                @endif
                                @if($model->managementreview==1)
                                <tr style="background-color:#ededed" class="managementreview-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Management Review</span></td>

                                </tr>
                                <tr style="background-color:white" class="managementreview-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Management Review Meeting Controls </span></td>
                                    <td><span class="label label-success" style="font-size:11px">Record Minutes, Add Action Plans, Change Schedule, Cancel the Meeting, Update Status</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="management_review_meeting" value="management_review_meeting" id="example-sw-custom-success96" class="custom-control-input"  {{ $management_review_meeting ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success96"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="managementreview-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px"> Delete</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Delete management review records through the module’s record actions when deletion is available.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="management_review_meeting_delete" value="management_review_meeting_delete" id="example-sw-custom-success108" class="custom-control-input"  {{ $management_review_meeting_delete ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success108"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif

                                @if($model->incidentreport==1)
                                <tr style="background-color:#ededed" class="incidentreport-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Incident Report</span></td>

                                </tr>
                                <tr style="background-color:white" class="incidentreport-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Incident Report Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review incident reports assigned to you as reviewer.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="increviewer" value="increviewer" id="example-sw-custom-success42" class="custom-control-input"  {{ count($Incidentreviewers)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success42"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="incidentreport-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Approver</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Approve incident reports assigned to you and review incidents submitted for closure.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="incapprover" value="incapprover" id="example-sw-custom-success43" class="custom-control-input"  {{ count($incidentapprover)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success43"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="incidentreport-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete incident reports through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="incDelete" value="incDelete" id="example-sw-custom-success44" class="custom-control-input"  {{ $incident_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success44"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="incidentreport-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update incident reports when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="incEdit" value="incEdit" id="example-sw-custom-success45" class="custom-control-input"  {{ $incident_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success45"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="incidentreport-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Change Reviewer and Approver</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Reassign the reviewer or approver for an incident report or its investigation.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="incident_change_rev_app" value="incident_change_rev_app" id="example-sw-custom-success79" class="custom-control-input"  {{ $incident_change_rev_approver ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success79"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->hr==1)
                                <tr style="background-color:#ededed" class="hr-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">HR</span></td>

                                </tr>
                                <tr style="background-color:white" class="hr-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Training Coordinator</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Create and update training schedules and training reports.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="trainingcoordinator" value="trainingcoordinator" id="example-sw-custom-success46" class="custom-control-input"  {{ count($trainingcoordinators)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success46"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="hr-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete HR records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="hrDelete" value="hrDelete" id="example-sw-custom-success47" class="custom-control-input"  {{ $hr_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success47"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="hr-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update HR records when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="hrEdit" value="hrEdit" id="example-sw-custom-success48" class="custom-control-input"  {{ $hr_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success48"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->vendormanagement==1)
                                <tr style="background-color:#ededed" class="vendormanagement-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Vendor</span></td>

                                </tr>
                                <tr style="background-color:white" class="vendormanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Create vendor records</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Add vendor records and import vendor lists.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="supplierapprover" value="supplierapprover" id="example-sw-custom-success49" class="custom-control-input"  {{ count($supplierapprovers)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success49"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="vendormanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Review</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review a submitted vendor record.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="vendorReview" value="vendorReview" id="example-sw-custom-success93" class="custom-control-input"  {{ $vendor_review ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success93"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="vendormanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Approve</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Approve a submitted vendor record.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="vendorApprove" value="vendorApprove" id="example-sw-custom-success94" class="custom-control-input"  {{ $vendor_approve ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success94"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="vendormanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete vendor records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="vendorDelete" value="vendorDelete" id="example-sw-custom-success50" class="custom-control-input"  {{ $vendor_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success50"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="vendormanagement-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update vendor records when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="vendorEdit" value="vendorEdit" id="example-sw-custom-success51" class="custom-control-input"  {{ $vendor_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success51"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->wastemanagement==1)
                                <tr style="background-color:#ededed" class="wastemanagement-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Waste Management</span></td>

                                </tr>
                                <tr style="background-color:white" class="wastemanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:13px">Waste Management Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review submitted waste management requests.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="wastereviewer" value="wastereviewer" id="example-sw-custom-success52" class="custom-control-input"  {{ count($wastereviewer)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success52"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="wastemanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:13px">Waste management approver</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Approve waste management requests at the approval stage.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="wasteapprover" value="wasteapprover" id="example-sw-custom-success53" class="custom-control-input"  {{ count($wasteapprover)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success53"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="wastemanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:13px">Disposal / Sales Request Authority</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Create a request to dispose of or sell scrap.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="wastetransfer" value="wastetransfer" id="example-sw-custom-success90" class="custom-control-input"  {{ count($wastetrfauthty)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success90"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="wastemanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:13px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete waste management records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="wasteDelete" value="wasteDelete" id="example-sw-custom-success54" class="custom-control-input"  {{ $waste_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success54"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="wastemanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:13px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update waste management records when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="wasteEdit" value="wasteEdit" id="example-sw-custom-success55" class="custom-control-input"  {{ $waste_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success55"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="wastemanagement-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:13px">Delete Transfer Request</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete a waste transfer request when the workflow permits.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="wasteTrDelete" value="wasteTrDelete" id="example-sw-custom-success74" class="custom-control-input"  {{ $waste_tr_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success74"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="wastemanagement-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:13px">Edit Transfer Request</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Update a waste transfer request when the workflow permits.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="wasteTrEdit" value="wasteTrEdit" id="example-sw-custom-success75" class="custom-control-input"  {{ $waste_tr_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success75"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->calibration==1)
                                <tr style="background-color:#ededed" class="calibration-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Calibration</span></td>

                                </tr>
                                <tr style="background-color:white" class="calibration-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Calibration Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review calibration submissions for instruments in the register.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="calibrationreviewer" value="calibrationreviewer" id="example-sw-custom-success56" class="custom-control-input" style="position: fixed; left: 600px" {{ count($Calibrationreviewer)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success56"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="calibration-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Add Instrument</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Add an instrument to the calibration register.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="calibrationAdd" value="calibrationAdd" id="example-sw-custom-success57" class="custom-control-input" style="position: fixed; left: 600px" {{ $cal_add ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success57"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="calibration-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete instruments in the calibration register through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="calibrationDelete" value="calibrationDelete" id="example-sw-custom-success58" class="custom-control-input" style="position: fixed; left: 600px" {{ $cal_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success58"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="calibration-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update instruments in the calibration register when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="calibrationEdit" value="calibrationEdit" id="example-sw-custom-success58b" class="custom-control-input" style="position: fixed; left: 600px" {{ $cal_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success58b"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->nearmiss==1)
                                <tr style="background-color:#ededed" class="nearmiss-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Near Miss</span></td>

                                </tr>
                                <tr style="background-color:white" class="nearmiss-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Near Miss Reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">To make initial review of any added issue in ‘Near Miss’ module; To review proposed actions; to close issue if the implementation status shown as 100 %</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="nearmiss" value="nearmiss" id="example-sw-custom-success59" class="custom-control-input" style="position: absolute;" {{ count($nearmiss)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success59"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="nearmiss-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete near-miss reports through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="nearmissDelete" value="nearmissDelete" id="example-sw-custom-success60" class="custom-control-input" style="position: absolute;" {{ $nearmiss_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success60"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="nearmiss-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Open the edit form and update near-miss reports when their workflow stage allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="editNearmiss" value="editNearmiss" id="example-sw-custom-success61" class="custom-control-input" style="position: absolute;" {{ $nearmiss_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success61"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="nearmiss-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Responsibility Change</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Reassign the person responsible for a record in Near Miss.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="nearmissRC" value="nearmissRC" id="example-sw-custom-success73" class="custom-control-input"  {{ $nearmiss_RC ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success73"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->occhealth==1)
                                <tr style="background-color:#ededed" class="occhealth-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Occupational Health</span></td>

                                </tr>
                                <tr style="background-color:white" class="occhealth-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Company Doctor</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Enter information in occupational health records.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="doctor" value="doctor" id="example-sw-custom-success62" class="custom-control-input"  {{ count($compdoctors)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success62"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="occhealth-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete occupational health records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="doctorDelete" value="doctorDelete" id="example-sw-custom-success63" class="custom-control-input"  {{ $doctor_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success63"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="occhealth-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update occupational health records when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="doctorEdit" value="doctorEdit" id="example-sw-custom-success64" class="custom-control-input"  {{ $doctor_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success64"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                @if($model->maintainance == 1)
                                <tr style="background-color:#ededed" class="maintainance-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">Maintenance</span></td>

                                </tr>
                                <tr style="background-color:white" class="maintainance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Mechanical maintenance reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review submitted mechanical maintenance records.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="mainreviewer" value="mainreviewer" id="example-sw-custom-success65" class="custom-control-input"  {{ count($Mainreviewer)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success65"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="maintainance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Electrical maintenance reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review submitted electrical maintenance records.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="mainelectrical" value="mainelectrical" id="example-sw-custom-success66" class="custom-control-input"  {{ count($Mainelectrical)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success66"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="maintainance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Instrumentation maintenance reviewer</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Review submitted instrumentation maintenance records.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="maininstrument" value="maininstrument" id="example-sw-custom-success67" class="custom-control-input"  {{ count($Maininstrument)>0 ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success67"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="maintainance-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete maintenance records through the module’s record actions when deletion is available.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="deletemaintanance" value="deletemaintanance" id="example-sw-custom-success68" class="custom-control-input"  {{ $maintenance_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success68"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="maintainance-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Open the edit form and update maintenance records when their workflow stage allows changes.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="editmaintanance" value="editmaintanance" id="example-sw-custom-success69" class="custom-control-input"  {{ $maintenance_edit ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success69"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                <tr style="background-color:#ededed" class="elearning-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">E-learning</span></td>
                                </tr>
                                <tr style="background-color:white" class="elearning-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td><span class="label label-success" style="font-size:12px">Create courses and manage lessons</span></td>
                                        <td><span class="label label-success" style="font-size:11px">Create and publish courses and microlearning lessons.</span></td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="addcontent" value="addcontent" id="example-sw-custom-success98" class="custom-control-input"  {{ $elearning_add_content ? 'checked' : ''}}>
                                                <label class="custom-control-label" for="example-sw-custom-success98"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @include('admin.energy.role-rows')
                                @if($energyRolesReady)
                                    @php($permissionNumber += count(\App\Services\EnergyPermissions::all()))
                                @endif
                                @if((int) $model->customer_satisfaction === 1)
                                    <tr class="customer_satisfaction-module module-wrap">
                                        <td colspan="4" data-permission-group>Customer Satisfaction</td>
                                    </tr>
                                    <tr class="customer_satisfaction-module module-wrap">
                                        <td class="permission-number">{{ ++$permissionNumber }}</td>
                                        <td>Send Survey</td>
                                        <td>Send customer satisfaction surveys and view survey requests.</td>
                                        <td>
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="customer_survey_requester" id="example-sw-custom-success100" class="custom-control-input"
                                                    value="customerSurveyRequester" {{ count($customerSurveyRequester) > 0 ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="example-sw-custom-success100"></label>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                <tr style="background-color:#ededed" class="other-module module-wrap">
                                    <td colspan="4" data-permission-group><span class="label label-success font-weight-bold" style="font-size:13px;">All Modules</span></td>
                                </tr>
                                <tr style="background-color:white" class="other-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Management Representative</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Grants broad access across enabled modules as the Management Representative. Individual workflow rules can still apply.</span></td>
                                    <td>
                                        @if(count($Representative)>0)
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="managementrepresentative" id="example-sw-custom-success1" class="custom-control-input" value="managementrepresentative"  checked>
                                                <label class="custom-control-label" for="example-sw-custom-success1"></label>
                                            </div>
                                        @else
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="managementrepresentative" id="example-sw-custom-success1" class="custom-control-input" value="managementrepresentative" >
                                                <label class="custom-control-label" for="example-sw-custom-success1"></label>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="other-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Archive Privilege</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Archive records in modules that support archiving.</span></td>
                                    <td>
                                        @if(count($Archiveprivilege)>0)
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="archiveprivilege" value="archiveprivilege" id="example-sw-custom-success7" class="custom-control-input"  checked>
                                                <label class="custom-control-label" for="example-sw-custom-success7"></label>
                                            </div>
                                        @else
                                            <div class="custom-control custom-switch custom-control-success mb-1">
                                                <input type="checkbox" name="archiveprivilege" value="archiveprivilege" id="example-sw-custom-success7" class="custom-control-input" >
                                                <label class="custom-control-label" for="example-sw-custom-success7"></label>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="other-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Delete</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Delete records in supported modules where the workflow allows deletion.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="deleteAll" value="deleteAll" id="example-sw-custom-success8" class="custom-control-input"  {{ $all_delete ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success8"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr class="other-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td>Select records in registers</td>
                                    <td>Enables additional row selection controls in supported registers.</td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="selectRegisterRecords" value="1" id="select-register-records" class="custom-control-input" {{ $register_selection ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="select-register-records"><span class="sr-only">Select records in registers</span></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="other-module module-wrap">
                                    <td class="permission-number">{{ ++$permissionNumber }}</td>
                                    <td><span class="label label-success" style="font-size:12px">Edit</span></td>
                                    <td><span class="label label-success" style="font-size:11px">Edit records in supported modules where the workflow allows changes.</span></td>
                                    <td>
                                        <div class="custom-control custom-switch custom-control-success mb-1">
                                            <input type="checkbox" name="editAll" value="editAll" id="example-sw-custom-success9" class="custom-control-input"  {{ $all_edit ? 'checked' : ''}}>
                                            <label class="custom-control-label" for="example-sw-custom-success9"></label>
                                        </div>
                                    </td>
                                </tr>
                                <tr style="background-color:white" class="not-found-module module-wrap">
                                    <td colspan="4" class="text-center"><span class="label label-success text-danger" style="font-size:11px">No permissions match these filters</span></td>
                                </tr>
                                </tbody>
                            </table>
                            </div>
                        </form>
                        <!--<br>-->
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
<script>
    $(function () {
        const rows = $('.admin-access-table .module-wrap').not('.not-found-module').get();
        const inputs = [];
        const account = $('#permission-account');
        const currentAccount = account.val();
        if ($.fn.select2) account.select2({width: '100%'});
        $('#permission-account-picker').on('submit', event => {
            if (account.val() === currentAccount) {
                event.preventDefault();
                return;
            }
            confirmPermissionNavigation(event);
        });
        $('[data-permission-workspace-link]').on('click', confirmPermissionNavigation);

        function confirmPermissionNavigation(event) {
            const reason = document.getElementById('energy-role-reason');
            const hasChanges = inputs.some(({input}) => input.checked !== input.defaultChecked)
                || (reason && reason.value !== reason.defaultValue);
            if (hasChanges && !window.confirm('Leave without saving your permission changes?')) {
                event.preventDefault();
            }
        }
        let heading;
        const groups = new Map();

        rows.forEach(row => {
            const input = row.querySelector('input[type="checkbox"]');
            if (row.querySelector('[data-permission-group]')) {
                heading = row;
                heading.classList.add('permission-group');
                groups.set(heading, []);
                return;
            }
            groups.get(heading)?.push({row, input});
            if (!input) return;
            const name = row.cells[1].textContent.trim();
            const label = input.nextElementSibling;
            input.id = 'permission-control-' + inputs.length;
            input.setAttribute('aria-label', name);
            input.setAttribute('role', 'switch');
            if (label?.matches('label')) label.htmlFor = input.id;
            row.cells[1].querySelector('label')?.setAttribute('for', input.id);
            const status = document.createElement('span');
            status.className = 'permission-state';
            input.parentElement.append(status);
            inputs.push({input, status});
        });

        function filterPermissions() {
            const module = $('#module').val();
            const search = $('#permission-search').val().trim().toLowerCase();
            const status = $('#permission-status').val();
            $('#standard-role-actions').toggle(module !== 'energyperformance');
            let matches = 0;
            let visibleGroups = 0;

            groups.forEach((entries, group) => {
                const inModule = !module || group.classList.contains(module + '-module');
                const groupMatches = group.textContent.toLowerCase().includes(search);
                let showGroup = false;
                entries.forEach(({row, input}) => {
                    const show = inModule && (!input || (
                        (groupMatches || row.cells[1].textContent.toLowerCase().includes(search) || row.cells[2].textContent.toLowerCase().includes(search)) &&
                        (!status || input.checked === (status === 'granted'))
                    ));
                    row.hidden = !show;
                    if (show && input) matches++;
                    if (show) showGroup = true;
                });
                group.hidden = !showGroup;
                if (showGroup) visibleGroups++;
            });
            inputs.forEach(({input, status}) => {
                status.textContent = input.checked ? 'Granted' : 'Not granted';
                status.classList.toggle('is-granted', input.checked);
            });
            $('#permission-granted-count').text(inputs.filter(({input}) => input.checked).length + ' of ' + inputs.length + ' granted');
            const pending = inputs.filter(({input}) => input.checked !== input.defaultChecked).length;
            $('#permission-pending-count').prop('hidden', !pending)
                .text(pending + (pending === 1 ? ' unsaved change' : ' unsaved changes'));
            $('#permission-result-count').text(matches + (matches === 1 ? ' permission shown' : ' permissions shown'));
            $('.not-found-module').toggle(!visibleGroups || (!matches && Boolean(search || status)));
        }

        $('#module, #permission-status, .admin-access-table input[type="checkbox"]').on('change', filterPermissions);
        $('#permission-search').on('input', filterPermissions);
        $('#module').closest('form').on('reset', () => setTimeout(filterPermissions, 0));
        filterPermissions();
    })
</script>
@endsection
