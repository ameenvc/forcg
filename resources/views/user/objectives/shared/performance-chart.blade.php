 <section class="objective-performance-panel"><div class="objective-panel-heading"><div><h2>Target and actual</h2><p>Recorded period values{{ $performance['unit']?' · '.$performance['unit']:'' }}. Missing results are left blank.</p></div><div class="objective-trend-legend">@if($objective->target_nature==='range')<span><i></i>Lower / upper limits</span>@else<span><i></i>Target</span>@endif<span><i></i>Actual</span></div></div>
 @if(count($performance['dots']))
 <svg class="objective-performance-chart" viewBox="0 0 800 245" role="img" aria-label="Target and actual trend. Exact values are listed in the period results table.">
 <line x1="40" y1="210" x2="760" y2="210" class="objective-chart-axis"/><text x="4" y="38">{{ $performance['max'] }}</text><text x="4" y="214">{{ $performance['min'] }}</text>
 @foreach($performance['points'] as $kind=>$points)
 @php $segments=explode('|',implode(' ',array_map(function($point){return $point===null?'|':$point;},$points))); @endphp
 @foreach($segments as $segment)@if(trim($segment))<polyline class="objective-trend-{{ $kind }}" points="{{ trim($segment) }}"/>@endif @endforeach
 @endforeach
 @foreach($performance['dots'] as $dot)<circle class="objective-dot-{{ $dot['kind'] }}" cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="4"><title>{{ $dot['label'] }}</title></circle>@endforeach
 <text x="40" y="238">{{ $performance['rows']->first()['period'] }}</text>@if($performance['total']>1)<text x="760" y="238" text-anchor="end">{{ $performance['rows']->last()['period'] }}</text>@endif
 </svg>
 @else<div class="objective-report-empty"><i class="fa fa-chart-line" aria-hidden="true"></i><h3>No numeric results yet</h3><p>Record a period target and actual result to start tracking performance.</p></div>@endif
 @if(in_array($objective->target_nature,['milestone','yes_no']))<p class="objective-method-note">Plot values: 1 = {{ $objective->target_nature==='milestone'?'completed':'yes' }}; 0 = {{ $objective->target_nature==='milestone'?'not completed':'no' }}. A blank remains unreported.</p>@endif
 <p class="objective-method-note">Values from another measurement method or unit remain in the period table.</p>
 </section>
