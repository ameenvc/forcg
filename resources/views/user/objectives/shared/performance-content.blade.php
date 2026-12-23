<div class="objective-performance" data-performance-report>
 <div class="objective-performance-context"><span>{{ $objective->frequency ? $objective->frequency.' reporting' : 'Reporting frequency not set' }}</span><span>{{ \App\Services\ObjectiveMeasurement::METHODS[$objective->target_nature]??'Method not set' }}</span><span>{{ $performance['year'] ?: 'All recorded years' }}</span><span>Baseline: {{ $objective->baseline ?? 'Not recorded' }} {{ $performance['unit'] }}</span></div>
 <div class="objective-performance-summary">
  <div><small>Overall target</small><strong>{{ app(\App\Services\ObjectiveMeasurement::class)->target($objective) ?? '—' }} <span>{{ $performance['unit'] }}</span></strong></div>
  <div><small>Recorded overall actual</small><strong>{{ $objective->oachieved ?? '—' }} <span>{{ $performance['unit'] }}</span></strong></div>
  <div><small>Periods reported</small><strong>{{ $performance['reported'] }} <span>/ {{ $performance['total'] }}</span></strong></div>
  <div><small>Periods meeting target</small><strong>{{ $performance['met'] }}</strong></div>
 </div>
 @include('user.objectives.shared.performance-chart')
 <section class="objective-performance-panel"><div class="objective-panel-heading"><div><h2>Period results</h2><p>Each result is compared with its own target and objective direction.</p></div></div>
 <div class="objective-performance-table-wrap"><table class="table objective-performance-table"><thead><tr><th>Reporting period</th><th>Target</th><th>Actual</th><th>Assessment</th></tr></thead><tbody>
 @forelse($performance['rows'] as $period)<tr><td>{{ $period['period'] }}</td><td>{{ $period['target_display'] ?? '—' }}</td><td>{{ $period['actual_display'] ?? '—' }}</td><td><span class="objective-outcome objective-outcome-{{ $period['outcome'] }}">{{ $period['label'] }}</span></td></tr>@empty<tr><td colspan="4">No period results recorded for this selection.</td></tr>@endforelse
 </tbody></table></div></section>
 @if($objective->CAR)<section class="objective-performance-panel"><div class="objective-panel-heading"><h2>Corrective action reference</h2></div><p class="rq-prose">{{ $objective->CAR }}</p></section>@endif
 <p class="objective-method-note">Overall actual is the saved overall result. Period values are not added or averaged automatically. Performance assessment is separate from workflow approval.</p>
</div>
