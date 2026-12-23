<section class="corrective-analysis-panel" aria-labelledby="corrective-recurrence">
    <h3 id="corrective-recurrence">Recurrence and effectiveness</h3>
    <p class="corrective-workload-caption">NCRs in the selected creation years. A record can appear in more than one count. Failed verification uses the latest saved effectiveness outcome.</p>
    @foreach($overview['exceptions'] as $label => $records)
        @include('user.record-workflow.exception-records', ['label' => $label, 'records' => $records])
    @endforeach
</section>
