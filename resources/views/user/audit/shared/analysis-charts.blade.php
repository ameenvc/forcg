@php
 $auditChartTools=$auditChartTools??false;
 $definitions=[
  ['attention','Needs attention','Find overdue work and see where open findings are waiting.',['findings-aging','findings-open-due','findings-workflow']],
  ['actions','Corrective actions','Track implementation, outstanding responses and closure timing.',['findings-progress','findings-awaiting','findings-timing']],
  ['trends','Findings over time','Compare creation and closure trends across months and years.',['findings-months','findings-closure-months','findings-years']],
  ['coverage','Finding types & coverage','Understand the distribution of open and historical findings.',['findings-open-types','findings-all-types']],
  ['schedules','Audit programme','Review scheduled workload, completion and recorded audit outcomes.',['audit-stages','audit-monthly','audit-planned-completed','audit-completed-closed','audit-nc']]
 ];
 $chartBlocks=[];$assigned=[];
 foreach($definitions as $definition){$items=array_values(array_filter($charts,function($chart)use($definition){return in_array($chart['id'],$definition[3],true);}));if($items){$chartBlocks[]=['id'=>$definition[0],'title'=>$definition[1],'description'=>$definition[2],'charts'=>$items];$assigned=array_merge($assigned,array_column($items,'id'));}}
 $remaining=array_values(array_filter($charts,function($chart)use($assigned){return !in_array($chart['id'],$assigned,true);}));
 if($remaining)$chartBlocks[]=['id'=>'more','title'=>'Additional insights','description'=>'Further analysis for the selected records.','charts'=>$remaining];
@endphp
<section aria-label="Detailed analysis graphs" class="audit-restored-analysis">
<div class="audit-analysis-navigation">
<nav class="audit-analysis-jumps" aria-label="Analysis sections">@foreach($chartBlocks as $block)<a href="#audit-insights-{{ $block['id'] }}">{{ $block['title'] }} <span aria-hidden="true">↗</span></a>@endforeach</nav>

</div>
@foreach($chartBlocks as $block)
<section class="audit-insight-block" id="audit-insights-{{ $block['id'] }}" aria-labelledby="audit-block-{{ $block['id'] }}">
<header class="audit-insight-block-heading"><div><span class="audit-insight-eyebrow">{{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }} / INSIGHTS</span><h2 id="audit-block-{{ $block['id'] }}">{{ $block['title'] }}</h2><p>{{ $block['description'] }}</p></div><a href="#audit-analysis-overview" class="audit-insight-back">Back to overview ↑</a></header>
@if(($auditBlockFilters??false)&&in_array($block['id'],['attention','schedules'],true))@include('user.audit.shared.analysis-block-filters',['analysisBlock'=>$block['id']])@endif
@if($block['id']==='trends')
<div class="audit-trend-controls"><label for="audit-trend-years">Compare years <select id="audit-trend-years" class="form-control" data-audit-trend-years><option value="1">Latest year</option><option value="3" selected>Latest 3 years</option><option value="5">Latest 5 years</option><option value="0">All years</option></select></label><span class="audit-help" data-audit-trend-scope role="status" aria-live="polite"></span></div>
@endif
@if($block['id']==='schedules'&&($canScheduleAnalysis??false))
<div class="audit-analysis-highlights" aria-label="Audit programme highlights">
<article class="audit-highlight"><div class="audit-highlight-art" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'calendar'])</div><div><span>Scheduled audits</span><strong>{{ number_format(array_sum($stages)) }}</strong><p>{{ $filters['year']??'All years' }} · Audits matching the programme filters, across every recorded stage.</p></div></article>
<article class="audit-highlight"><div class="audit-highlight-art" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'check'])</div><div><span>Completed or closed</span><strong>{{ number_format(($stages['Completed']??0)+($stages['Permanently closed']??0)) }}</strong><p>Audits recorded as completed or finally closed. Checklist answer progress is measured separately.</p></div></article>
<article class="audit-highlight audit-highlight-review"><div class="audit-highlight-art" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'users'])</div><div><span>Departments scheduled</span><strong>{{ $scheduledDepartmentCount }}</strong><p>Departments represented in the selected programme. Compare the workload and completion graphs below.</p></div></article>
</div>
@endif
<div class="audit-chart-grid {{ count($block['charts'])===2?'audit-chart-grid-pair':'' }} {{ in_array($block['id'],['actions','trends'])?'audit-chart-grid-readable':'' }}">
@foreach($block['charts'] as $chart)
<section class="audit-panel audit-chart-panel" data-audit-chart-panel="{{ $chart['id'] }}" aria-labelledby="{{ $chart['id'] }}-title">
<div class="audit-chart-heading"><h2 id="{{ $chart['id'] }}-title">{{ $chart['title'] }}</h2>@if($auditChartTools)<label class="audit-chart-selection"><input type="checkbox" data-audit-chart-select="{{ $chart['id'] }}" aria-label="Select {{ $chart['title'] }} for export"> Select</label>@endif</div>
@if(count($chart['labels'])&&count($chart['series']))
<div class="audit-chart-frame"><canvas data-theme-preserve="true" id="{{ $chart['id'] }}" role="img" aria-label="{{ $chart['title'] }}. Exact figures are available in the data table below."></canvas></div>
@if($chart['note'])<details class="audit-chart-context"><summary>About this graph</summary><p class="audit-help">{{ $chart['note'] }}</p></details>@endif
<details class="audit-chart-data"><summary>View data table</summary><div class="audit-table-scroll" tabindex="0" role="region" aria-label="{{ $chart['title'] }} data"><table class="table audit-register-table"><thead><tr><th scope="col">Department / period</th>@foreach($chart['series'] as $series)<th scope="col">{{ $series['label'] }}</th>@endforeach</tr></thead><tbody>@foreach($chart['labels'] as $index=>$label)<tr><th scope="row">{{ $label }}</th>@foreach($chart['series'] as $series)<td>{{ $series['data'][$index]??0 }}</td>@endforeach</tr>@endforeach</tbody></table></div></details>
@else<p class="audit-empty">No dated or matching records available for this graph.</p>@endif
</section>
@endforeach
</div>
</section>
@endforeach
</section>
<script type="application/json" data-audit-analysis-charts>{!! json_encode($charts,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@once
<script defer src="{{ asset('js/plugins/chart.js/Chart.bundle.min.js') }}"></script>
<script defer src="{{ asset('js/audit-analysis-charts.js') }}?v={{ filemtime(public_path('js/audit-analysis-charts.js')) }}"></script>

@endonce
