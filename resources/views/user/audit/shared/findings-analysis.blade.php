@unless($findingScopeShown??false)
<p class="audit-help">Current status of internal audit findings @if(!empty($filters['opened_year']))created in {{ $filters['opened_year'] }}@else across all creation years, including older open findings @endif. Schedule year does not limit these totals. @if(!empty($filters['q']))Search is active: “{{ $filters['q'] }}”. @endif Select a metric to open its matching findings.</p>
@endunless
<div class="audit-analysis-kpis">@foreach(['overdue'=>'Overdue findings','open'=>'Open findings','review'=>'Awaiting review','closure'=>'Ready for closure','closed'=>'Closed','all'=>'All findings'] as $value=>$label)<a class="audit-panel" href="{{ route('action.viewlist',array_merge($filters,['view'=>$value])) }}"><span>{{ $label }}</span><strong>{{ $counts[$value] }}</strong></a>@endforeach</div>
@unless($findingDeferDepartments??false)@include('user.audit.shared.finding-departments')@endunless
