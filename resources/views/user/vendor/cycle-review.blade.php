@extends('layouts.backend')
@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Review vendor evaluation', 'vendorEmbeddedHeader' => true])
    <div class="admin-home vendor-page-body">
    <section class="admin-home-panel vendor-form-panel">
        <div class="admin-home-panel-heading">
            <div><h2>{{ $vendor->vendor_name }}</h2><p>Evaluation cycle {{ $cycleNumber ?? '—' }}</p></div>
            <div>
            <a class="btn btn-outline-primary" href="{{ route('vendor.detail', $vendor->id) }}">Vendor record</a>
                @if($canStartVendorCorrective)
                    <a class="btn btn-outline-primary" href="{{ url('user/corrective/addcorrective').'?vendor_evaluation_cycle='.$cycle->id }}">Create corrective action</a>
                @endif
            </div>
        </div>
        @include('user.vendor.linked-correctives')
        @if(!empty($procurementEvidence))
            <section class="border rounded p-3 mb-3">
                <h3 class="h5">Supply Chain evidence for this cycle</h3>
                @include('user.vendor._procurement-metrics', ['scorecard' => $procurementEvidence])
            </section>
        @endif
        @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
        <p>Each role carries equal weight. Result bands are Poor (0–39%), Below average (over 39–59%), Fair (over 59–74%), Good (over 74–89%), and Excellent (over 89–100%).</p>
        <div class="vendor-cycle-score-grid">
        @foreach(\App\Http\Controllers\VendorCycleController::ROLES as $role => [$assignment, $label])
            @php
                $submission = $submissions->firstWhere('role', $role);
            @endphp
            <section class="border rounded p-3 mb-3">
                <h3 class="h5">{{ ['compliance' => 'System and Compliance', 'supply_chain' => 'Supply Chain'][$role] ?? $label }}</h3>
                @if($assignee = $assignees->get($cycle->$assignment))<p class="text-muted mb-2">Assigned to {{ $assignee }}</p>@endif
                @if($submission)
                    <p class="h5">{{ $submission->score }}% <small class="text-muted">submitted</small></p>
                    @include('user.vendor.submission-details', [
                        'submission' => $submission, 'submissionFiles' => $evidence->get($submission->id, collect()),
                    ])
                @else
                    <p class="mb-0">Awaiting submission</p>
                @endif
            </section>
        @endforeach
        </div>
        @if($decision)
            <h3 class="h5">{{ $decision->decision === 'approved' ? 'Approved' : 'Changes requested' }}</h3>
            @if($decision->score !== null)@include('user.vendor.score-gauge', ['score' => $decision->score, 'scoreLabel' => 'Final approved score'])@endif
            <p>{{ $decision->reason }}</p>
        @elseif($submittedByViewer && !$cycle->superseded_at)
            <p class="alert alert-info">An independent approver must decide this cycle because you submitted an evaluation for it.</p>
        @elseif(!$cycle->superseded_at && $submissions->count() === count(\App\Http\Controllers\VendorCycleController::ROLES))
            <form method="post" action="{{ route('vendor.cycle.decide', $cycle->id) }}">
                @csrf
                <label for="decision-reason">Decision reason</label>
                <textarea id="decision-reason" name="reason" class="form-control mb-3" required maxlength="2000">{{ old('reason') }}</textarea>
                @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
                <fieldset class="mb-3">
                    <legend class="h6">Roles to return for changes</legend>
                    @foreach(\App\Http\Controllers\VendorCycleController::ROLES as $role => [$assignment, $label])
                        <label class="mr-3"><input type="checkbox" name="rework_roles[]" value="{{ $role }}" {{ in_array($role, old('rework_roles', []), true) ? 'checked' : '' }}> {{ ['compliance' => 'System and Compliance', 'supply_chain' => 'Supply Chain'][$role] ?? $label }}</label>
                    @endforeach
                </fieldset>
                <div class="record-intake-actions workflow-decision" role="group" aria-label="Evaluation review">
                    <span class="workflow-decision-title">Evaluation review</span>
                    <button type="submit" name="decision" value="changes_requested" class="btn workflow-decision-button workflow-decision-button--secondary">Return selected roles</button>
                    <button type="submit" name="decision" value="approved" class="btn workflow-decision-button workflow-decision-button--primary">Approve evaluation</button>
                </div>
            </form>
        @endif
    </section>
    </div>
</div>
@endsection
