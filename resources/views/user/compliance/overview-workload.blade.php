<div class="record-workflow">
    <div class="corrective-analysis-overview">
        @include('user.record-workflow.backlog-toolbar', [
            'backlogAnchor' => 'compliance-overview',
            'backlogAsOf' => 'As of '.$complianceOverview['asOf'],
            'backlogYear' => $complianceOverview['year'],
            'backlogYears' => $complianceOverview['years'],
            'backlogAction' => url('/user/compliance/companalysis').'#compliance-overview',
            'backlogFilterContext' => [],
            'backlogInputId' => 'compliance-opened-year',
        ])
        @php
            $cards = [
                ['Legal requirements in view', $complianceOverview['total'], route('compliance.register')],
                ['Not complied', count($complianceOverview['groups']['Not complied']), '#compliance-attention'],
                ['Evaluation or review pending', count($complianceOverview['groups']['Evaluation or review pending']), '#compliance-attention'],
                ['Periodic evaluation due', count($complianceOverview['groups']['Periodic evaluation due']), '#compliance-attention'],
            ];
        @endphp
        <div class="corrective-analysis-metrics">
            @foreach($cards as [$label, $count, $url])
                <a class="corrective-analysis-metric" href="{{ $url }}">
                    <span class="corrective-analysis-metric-label">{{ $label }}</span>
                    <strong @if($label === 'Not complied') class="corrective-analysis-overdue" @endif>{{ number_format($count) }}</strong>
                </a>
            @endforeach
        </div>
        <div class="corrective-analysis-grid corrective-attention-grid">
            <section class="corrective-analysis-panel" aria-labelledby="compliance-attention">
                <h3 id="compliance-attention">Needs attention</h3>
                <p class="corrective-workload-caption">Legal requirements you can access in the selected creation years.</p>
                @foreach($complianceOverview['groups'] as $label => $records)
                    @include('user.record-workflow.exception-records', ['label' => $label, 'records' => $records])
                @endforeach
            </section>
            @include('user.record-workflow.overview-profile', [
                'profileId' => 'compliance-evaluation-profile',
                'profileTitle' => 'Compliance profile',
                'profileMetric' => 'Complied among evaluated requirements',
                'profileCount' => $complianceOverview['workload']['statuses']['Complied'] ?? 0,
                'profileTotal' => $complianceOverview['evaluated'],
                'profileUnit' => 'evaluated requirements complied',
                'profileNote' => 'Evaluation coverage · '.number_format($complianceOverview['evaluated']).' of '.number_format($complianceOverview['total']).' requirements',
                'profileLinks' => ['#compliance-renewals' => 'View licence renewals'],
            ])
        </div>
    </div>
</div>
