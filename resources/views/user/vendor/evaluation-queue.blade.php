@extends('layouts.backend')
@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page vendor-queue-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'My vendor evaluations', 'vendorEmbeddedHeader' => true])
<div class="admin-home vendor-page-body">
    @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
    @if($vendorApprovals && $vendorApprovals->total())
        <section class="admin-home-panel mb-3" aria-labelledby="my-vendor-approvals">
            <div class="admin-home-panel-heading"><h2 id="my-vendor-approvals">Vendor approvals</h2></div>
            @include('user.vendor.vendor-approval-table', ['vendors' => $vendorApprovals, 'filters' => []])
        </section>
    @endif
    @if($evaluationApprovals && $evaluationApprovals->total())
        <section class="admin-home-panel mb-3" aria-labelledby="my-cycle-approvals">
            <div class="admin-home-panel-heading"><h2 id="my-cycle-approvals">Evaluation approvals</h2></div>
            @include('user.vendor.cycle-approval-table', ['cycles' => $evaluationApprovals])
        </section>
    @endif
    <section class="admin-home-panel" aria-labelledby="my-vendor-assignments">
        <div class="admin-home-panel-heading"><h2 id="my-vendor-assignments">My assignments</h2></div>
        <div class="table-responsive">
            <table class="table table-vcenter risk-module-table mb-0">
                <thead><tr><th scope="col">Vendor</th><th scope="col">Assigned roles</th><th scope="col">Requested</th><th scope="col">Cycle due date</th><th scope="col">Next re-evaluation due</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @forelse($vendors as $vendor)
                        @php
                            $cycle = $cycles->get($vendor->id);
                            $decision = $cycle ? $decisions->get($cycle->id) : null;
                            $submittedRoles = $cycle ? $submissions->get($cycle->id, collect())->pluck('role') : collect();
                            $assignedRoles = $cycle ? collect(\App\Http\Controllers\VendorCycleController::ROLES)->filter(function ($role) use ($cycle, $accountId) {
                                return (int) $cycle->{$role[0]} === (int) $accountId;
                            })->keys() : collect();
                            $pendingRoles = $assignedRoles->diff($submittedRoles);
                            $status = !$cycle ? 'Evaluation setup required' : ($decision === 'approved' ? 'Completed'
                                : ($pendingRoles->isEmpty() ? 'Submitted' : ($submittedRoles->intersect($assignedRoles)->isNotEmpty() ? 'In progress' : 'To do')));
                            $assignedEvaluations = [];
                            foreach (\App\Http\Controllers\VendorCycleController::ROLES as $role => [$assignment, $label]) {
                                if (!$assignedRoles->contains($role) || ($decision && !$submittedRoles->contains($role))) continue;
                                $done = $submittedRoles->contains($role);
                                $assignedEvaluations[] = [
                                    'label' => ($done ? 'View submitted' : 'Evaluate').' · '.$label,
                                    'href' => route('vendor.cycle.show', [$cycle->id, $role]),
                                ];
                            }
                        @endphp
                        <tr>
                            <td><a href="{{ route('vendor.detail', $vendor->id) }}">{{ $vendor->vendor_name }}</a></td>
                            <td>
                                @foreach(\App\Http\Controllers\VendorCycleController::ROLES as $role => [$assignment, $label])
                                    @if($cycle ? $assignedRoles->contains($role) : ((int) $vendor->$assignment === (int) $accountId))
                                        @php($roleState = !$cycle ? 'unavailable' : ($submittedRoles->contains($role) ? 'submitted' : ($decision ? 'closed' : 'pending')))
                                        <span class="vendor-evaluation-role" data-state="{{ $roleState }}">{{ $label }}@if($roleState === 'submitted') · Submitted @endif</span>
                                    @endif
                                @endforeach
                            </td>
                            <td>{{ \App\Helpers\SafetyDisplay::date($cycle->requested_at ?? $vendor->evaluation_requested_time) }}</td>
                            <td>{{ \App\Helpers\SafetyDisplay::date($cycle->due_date ?? null) }}</td>
                            <td>{{ \App\Helpers\SafetyDisplay::date(isset($firstApprovals[$vendor->id]) ? $vendor->due_date : null) }}</td>
                            <td>@include('shared.tables.workflow-status', ['stageMayWrap' => false, 'workflowStatus' => $status])</td>
                            <td class="vendor-queue-evaluation-action">
                                @if($cycle)
                                    @include('user.vendor.evaluation-control', [
                                        'evaluationControlId' => 'vendor-queue-evaluate-'.$vendor->id,
                                        'evaluationControlLabel' => $pendingRoles->isEmpty() || $decision ? 'View submissions' : 'Evaluate',
                                    ])
                                @else
                                    <span class="text-muted">A vendor manager needs to issue a current evaluation request.</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-muted py-4" colspan="7">No vendor evaluations are assigned to you.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($vendors->hasPages())<div class="mt-3">{{ $vendors->links() }}</div>@endif
    </section>
</div>
</div>
@endsection
