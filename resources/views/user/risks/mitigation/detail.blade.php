@extends('layouts.multiselect')
@section('content')
@include('shared.forms.risk-assets')
<div class="content risk-form-page risk-form-shell risk-module-page">
    <header class="rf-page-header">
        <a href="{{ route('mitigations.index') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Mitigation actions</a>
        <div class="rf-page-heading">
            <div class="rf-title-group"><span class="rf-header-icon" aria-hidden="true"><i class="fa fa-tasks"></i></span>
            <div><h1>Mitigation action details</h1><p>{{ $mitigation->action_id }} · {{ $mitigation->action_name }}</p></div></div>
            <div class="rf-detail-links">
                <button type="button" class="btn btn-secondary" onclick="window.print()"><i class="fa fa-print" aria-hidden="true"></i> Print</button>
                <a class="btn btn-primary" href="{{ route('mitigations.detail.pdf', $mitigation->id) }}"><i class="fa fa-file-pdf" aria-hidden="true"></i> Export PDF</a>
            </div>
        </div>
    </header>
@include('user.risks.section-navigation')
    <div class="block block-rounded rf-detail-grid">
        <section class="rf-detail-card">
            <h2><i class="fa fa-user-check" aria-hidden="true"></i> Accountability</h2>
            <dl>
                <dt>Owner</dt><dd>{{ optional($mitigation->user)->name ?: 'Not assigned' }}</dd>
                <dt>Department</dt><dd>{{ optional($mitigation->department)->departmentname ?: 'Not assigned' }}</dd>
                <dt>Priority</dt><dd>{{ ucfirst($mitigation->priority_level) }}</dd>
                <dt>Due date</dt><dd>{{ $mitigation->due_date ? date('d M Y', strtotime($mitigation->due_date)) : 'Not recorded' }}</dd>
            </dl>
        </section>
        <section class="rf-detail-card">
            <h2><i class="fa fa-chart-line" aria-hidden="true"></i> Implementation progress</h2>
            @php
                $isClosed = $mitigation->status == config('constants.risk_management.mitigation.closed');
                $progress = $isClosed ? 100 : max(0, min(100, (int)$mitigation->progress));
            @endphp
            @include('shared.module-progress', [
                'percent' => $progress,
                'caption' => $isClosed ? 'Closed' : null,
                'label' => 'Implementation progress',
            ])
            <p>Progress records implementation. Review the linked risk assessment to confirm the action’s effectiveness.</p>
        </section>
        <section class="rf-detail-card rf-detail-wide">
            <h2><i class="fa fa-clipboard-list" aria-hidden="true"></i> Action plan</h2>
            <h3>{{ $mitigation->action_name }}</h3>
            <p>{{ strip_tags($mitigation->action_description ?? '') }}</p>
            <dl><dt>Required resources</dt><dd>{{ $mitigation->resource_required ?: 'Not recorded' }}</dd><dt>Cost estimate</dt><dd>{{ $mitigation->cost_estimate !== null && $mitigation->cost_estimate !== '' ? (is_numeric($mitigation->cost_estimate) ? number_format($mitigation->cost_estimate, 2) : $mitigation->cost_estimate) : 'Not recorded' }}</dd></dl>
        </section>
        @if($mitigation->closure_review_notes ?? null)
        <section class="rf-detail-card rf-detail-wide"><h2>Effectiveness review &amp; evidence</h2><p class="rf-evidence-notes">{{ $mitigation->closure_review_notes }}</p></section>
        @endif
        <section class="rf-detail-card rf-detail-wide">
            <h2><i class="fa fa-shield-alt" aria-hidden="true"></i> Linked risks & assessment evidence</h2>
            @php
                $linkedRisks = collect($otherRisks ?? []);
                if ($mitigation->risk && !$linkedRisks->contains('Rid', $mitigation->risk->Rid)) $linkedRisks->prepend($mitigation->risk);
            @endphp
            @forelse($linkedRisks as $riskItem)
                <article class="rf-reduction-card">
                    <h3>@if(!$riskItem->deleted_at)<a href="{{ route('risk.detail', $riskItem->Rid) }}">{{ $riskItem->grp_id }} · {{ $riskItem->riskname }}</a>@else{{ $riskItem->grp_id }} · {{ $riskItem->riskname }} (Deleted)@endif</h3>
                    @php($history = $riskItem->mitigationHistories->where('mitigation_id', $mitigation->id)->first())
                    @if($history)
                        <div class="rf-reduction-grid"><div><strong>Before mitigation</strong><p>Likelihood {{ $history->existing_likelihood }} × Impact {{ $history->existing_impact }}<br>{{ $history->existing_risk }} risk</p></div><div><strong>Residual assessment</strong><p>Likelihood {{ $history->new_likelihood }} × Impact {{ $history->new_impact }}<br>{{ $history->new_risk }} risk</p></div></div>
                    @else
                        <p>No reviewed reduction assessment recorded for this action.</p>
                    @endif
                </article>
            @empty
                <p>No linked risks recorded.</p>
            @endforelse
        </section>
        <section class="rf-detail-card">
            <h2><i class="fa fa-paperclip" aria-hidden="true"></i> Supporting attachments</h2>
            <div class="rf-detail-links">
            @forelse($mitigation->attachments as $attachment)
                <a href="{{ asset('storage/mitigation/' . rawurlencode($attachment->attachment)) }}"><i class="fa fa-download" aria-hidden="true"></i> {{ $attachment->attachment }}</a>
            @empty
                <p>No attachments added.</p>
            @endforelse
            </div>
        </section>
        <section class="rf-detail-card">
            <h2><i class="fa fa-history" aria-hidden="true"></i> Record history</h2>
            <dl><dt>Added by</dt><dd>{{ optional($mitigation->createdBy)->name ?: 'Not recorded' }}<br>{{ $mitigation->created_at ? date('d M Y', strtotime($mitigation->created_at)) : '' }}</dd><dt>Last reviewed by</dt><dd>{{ optional($mitigation->reviewedBy)->name ?: 'Not reviewed' }}<br>{{ $mitigation->reviewed_date ? date('d M Y', strtotime($mitigation->reviewed_date)) : '' }}</dd></dl>
        </section>
    </div>
</div>
@include('shared.forms.risk-navigation-modal')
@endsection
