@if(app(\App\Services\RecordClosure::class)->canViewEvidence($historyModule, $historyRecord))
<section id="record-history" class="record-closure-evidence" aria-labelledby="record-history-title">
    <h2 id="record-history-title" class="h5">{{ $historyModule === 'complaint' ? 'Closure evidence' : 'Closure evidence and audit trail' }}</h2>
    @php($closure = json_decode($historyRecord->closure_evidence ?? '', true) ?: [])
    @if($closure)
        <dl class="record-intake-review">
            @foreach([
                'effectiveness' => 'Effectiveness outcome', 'verification_evidence' => 'Verification evidence',
                'verified_by' => 'Verifier', 'verified_at' => 'Verified at', 'similar_issues' => 'Similar issues',
                'risk_update' => 'Risk register decision', 'recurrence_notes' => 'Recurrence and risk review notes',
                'customer_outcome' => 'Customer response outcome', 'customer_response_date' => 'Response date',
                'customer_channel' => 'Response channel', 'customer_response' => 'Final response or reason no response was sent',
            ] as $field => $label)
                @if(!empty($closure[$field]))
                    <div><dt>{{ $label }}</dt><dd>{{ in_array($field, ['effectiveness', 'similar_issues', 'risk_update', 'customer_outcome'], true) ? ucfirst(str_replace('_', ' ', $closure[$field])) : (in_array($field, ['verified_at', 'customer_response_date'], true) ? \App\Helpers\SafetyDisplay::auditTimestamp($closure[$field]) : $closure[$field]) }}</dd></div>
                @endif
            @endforeach
            @if(!empty($closure['related_case_id']))
                <div><dt>Related case</dt><dd><a href="{{ route($closure['related_case_type'] === 'complaint' ? 'complaint.detail' : 'corrective.detail', $closure['related_case_id']) }}">Case #{{ $closure['related_case_id'] }}</a></dd></div>
            @endif
            @if(!empty($closure['related_risk_id']))
                <div><dt>Related risk</dt><dd><a href="{{ route('risk.detail', $closure['related_risk_id']) }}">Risk #{{ $closure['related_risk_id'] }}</a></dd></div>
            @endif
        </dl>
    @else
        <p class="text-muted">No structured closure evidence has been recorded.</p>
    @endif
    @if($historyModule !== 'complaint')
        @include('shared.forms.change-history', ['historyRecordId' => $historyRecord->id, 'compactChangeHistory' => $historyModule === 'corrective'])
    @endif
</section>
@if($historyModule === 'complaint')
    <section class="record-closure-evidence" aria-label="Complaint audit trail">
        @include('shared.forms.change-history', ['historyRecordId' => $historyRecord->id, 'compactChangeHistory' => true])
    </section>
@endif
@endif
