@extends('layouts.multiselect')

@section('content')
@include('user.context.assets')
@isset($contextPriorities)
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
@endisset
<div class="content cgbod-form risk-register risk-module-page context-workspace" id="risk-analysis">
    @include('user.context.header')
    @if($kind === 'change-analysis')
        <div class="analysis-rating-strip context-metrics">
            @foreach($totals as $page => $count)
                @php
                    $item = \App\Services\ContextRegister::PAGES[$page];
                @endphp
                <a href="{{ route($item[1]) }}">
                    <span class="risk-rating-icon">@include('user.audit.shared.icon', ['auditIcon' => $item[2]])</span>
                    <span class="risk-rating-copy"><span>{{ $item[0] }}</span><strong>{{ number_format($count) }}</strong></span>
                    <span class="risk-rating-arrow">@include('user.audit.shared.icon', ['auditIcon' => 'arrow-right'])</span>
                </a>
            @endforeach
        </div>
    @endif
    @if(!empty($contextPriorities))
        <div class="record-workflow context-review-analysis">
            <div class="corrective-analysis-overview">
                @include('shared.forms.analysis-toolbar')
                <div class="corrective-analysis-grid corrective-workload-grid overview-chart-grid">
                    @foreach($contextPriorities as $label => $priorities)
                        <section class="corrective-analysis-panel">
                            <h2>{{ $label }}</h2>
                            @if($label === 'Interested parties')
                                <p class="corrective-workload-caption">Review counts include parties with at least one matching requirement. A party may appear in several rows.</p>
                            @endif
                            <ul class="corrective-follow-up">
                                @foreach($priorities as $priority)
                                    <li><a href="{{ $priority['url'] }}">
                                        <strong class="corrective-follow-up-count @if($priority['overdue'] && $priority['count']) corrective-analysis-overdue @endif">{{ number_format($priority['count']) }}</strong>
                                        <span><strong>{{ $priority['label'] }}</strong></span>
                                        <span aria-hidden="true">→</span>
                                    </a></li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
    @if($charts)
    <div class="context-analysis-grid">
        @foreach($charts as $column => [$heading, $entries, $labels])
            <section class="rd-card analysis-card" aria-labelledby="context-chart-{{ $column }}">
                <div class="analysis-card-heading"><h2 id="context-chart-{{ $column }}">@include('user.audit.shared.icon', ['auditIcon' => 'chart']) {{ $heading }}</h2></div>
                @if($column === 'category')<p class="context-secondary">A change request can belong to more than one category.</p>@endif
                <ul class="context-bars">
                    @forelse($entries as $entry)
                        @php
                            $label = $entry->value === '' ? 'Unspecified' : ($labels[$entry->value] ?? $entry->value);
                            $share = round(100 * $entry->total / $totals['changes'], 1);
                        @endphp
                        <li>
                            <a href="{{ route('change-log.index', [$column => $entry->value === '' ? '__empty' : $entry->value]) }}">
                                <span>{{ $label }}</span><strong>{{ number_format($entry->total) }} <small>({{ $share }}%)</small></strong>
                                <span class="context-bar-track" aria-hidden="true"><span style="width: {{ $share }}%"></span></span>
                            </a>
                        </li>
                    @empty
                        <li>No change requests have been recorded.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
    @endif
</div>
@endsection
