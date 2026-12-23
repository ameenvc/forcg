@php
    $registerScope = array_filter(['tab' => 'all', 'opened_year' => $calibrationOverview['year']]);
    $metricDetails = [
        'Instruments' => ['fa-list', 'Registered instruments, including obsolete records.', route('calibration.index', $registerScope)],
        'Calibrated' => ['fa-check-circle', 'Instruments with more than 30 days until calibration is due.', route('calibration.viewlist', ['status' => 'calibrated'] + $registerScope)],
        'Expired' => ['fa-clock', 'Instruments past the calibration due date.', route('calibration.viewlist', ['status' => 'expired'] + $registerScope)],
        'Due within 30 days' => ['fa-calendar', 'Includes instruments due today.', route('calibration.viewlist', ['status' => 'neartoexpiry'] + $registerScope)],
        'Under calibration' => ['fa-tools', 'Instruments currently being calibrated.', route('calibration.viewlist', ['status' => 'under-calibration'] + $registerScope)],
    ];
    $tones = [
        'expired' => 'expired',
        'due within 30 days' => 'warning',
        'under calibration' => 'in-progress',
        'not calibrated' => 'warning',
        'no due date' => 'warning',
    ];
    $descriptions = [
        'Expired' => 'Review instruments past their calibration due date.',
        'Due within 30 days' => 'Plan calibration for instruments due today or in the next 30 days.',
        'Under Calibration' => 'Follow up on instruments already being calibrated.',
        'Not Calibrated' => 'Schedule initial calibration or confirm the instrument status.',
        'No due date' => 'Check the calibration record and set the next due date.',
    ];
@endphp
<div class="corrective-analysis-overview">
    @include('user.record-workflow.backlog-toolbar', [
        'backlogAnchor' => 'calibration-overview',
        'backlogAsOf' => 'As of '.$calibrationOverview['asOf'],
        'backlogYear' => $calibrationOverview['year'],
        'backlogYears' => $calibrationOverview['years'],
        'backlogAction' => url('/user/calibration/analysis'),
        'backlogFilterContext' => [],
        'backlogInputId' => 'calibration-opened-year',
    ])
    <div class="corrective-analysis-metrics">
        @foreach($metrics as $label => $count)
            @php
                [$icon, $description, $link] = $metricDetails[$label];
            @endphp
            <a class="corrective-analysis-metric" href="{{ $link }}" @if(strpos($link, '#') === 0) data-calibration-queue-link @endif>
                <span class="corrective-analysis-metric-label"><i class="fa {{ $icon }}" aria-hidden="true"></i> {{ $label }}</span>
                <strong @if($count && isset($tones[strtolower($label)])) data-calibration-tone="{{ $tones[strtolower($label)] }}" @endif>{{ number_format($count) }}</strong>
                <span class="corrective-analysis-metric-description">{{ $description }}</span>
            </a>
        @endforeach
    </div>
    <div class="corrective-analysis-grid corrective-attention-grid">
        <section class="corrective-analysis-panel corrective-follow-up-panel calibration-attention-panel" aria-labelledby="calibration-attention-title">
            <h2 id="calibration-attention-title">Needs attention</h2>
            <ul class="corrective-follow-up">
                @foreach($calibrationOverview['groups'] as $label => $group)
                    <li>
                        <details id="calibration-{{ \Illuminate\Support\Str::slug($label) }}">
                            <summary>
                                <strong class="corrective-follow-up-count" @if($group['count']) data-calibration-tone="{{ $tones[strtolower($label)] }}" @endif>{{ number_format($group['count']) }}</strong>
                                <span><strong>{{ $label }}</strong><small>{{ $descriptions[$label] }}</small></span>
                                <span aria-hidden="true">→</span>
                            </summary>
                            @if($group['records'])
                                @if($group['count'] > count($group['records']))
                                    <p class="corrective-workload-caption mt-2">Showing {{ count($group['records']) }} of {{ number_format($group['count']) }} instruments. <a class="d-inline p-0 border-0" href="{{ $registerUrl }}">Open the full register</a>.</p>
                                @endif
                                <ul class="list-unstyled pl-3">
                                    @foreach($group['records'] as $record)
                                        <li class="py-1">
                                            <a class="d-inline p-0 border-0" href="{{ $record['url'] }}">{{ $record['reference'] }}@if($record['title']) · {{ $record['title'] }}@endif</a>
                                            · {{ $record['department'] }}@if($record['due']) · Due {{ $record['due'] }}@endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="corrective-workload-caption mt-2">No matching instruments.</p>
                            @endif
                        </details>
                    </li>
                @endforeach
            </ul>
        </section>
        @include('user.record-workflow.overview-profile', [
            'profileId' => 'calibration-coverage',
            'profileTitle' => 'Calibration coverage',
            'profileMetric' => 'Within calibration date',
            'profileCount' => $calibrationOverview['valid'],
            'profileTotal' => $calibrationOverview['active'],
            'profileUnit' => 'non-obsolete instruments within their calibration date',
            'profileLinks' => ['#analysis-section-1' => 'Explore the instrument profile'],
        ])
    </div>
</div>
<script>
    document.querySelectorAll('[data-calibration-queue-link]').forEach(link => {
        link.addEventListener('click', () => {
            document.getElementById(link.hash.slice(1)).open = true;
        });
    });
</script>
