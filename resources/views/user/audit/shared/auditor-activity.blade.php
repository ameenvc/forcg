@if($activityStats)
<dl class="audit-auditor-activity {{ ($compactActivity??false)?'audit-auditor-activity-compact':'' }}" aria-label="Auditor activity totals" title="{{ $activityStats['scope'] }} · lifetime totals">
@foreach(['assigned'=>'Assigned','completed'=>'Completed','findings'=>'Findings raised'] as $key=>$label)<div><dt>{{ $label }}</dt><dd>{{ $activityStats[$key]===null?'—':number_format($activityStats[$key]) }}</dd></div>@endforeach
@unless($compactActivity??false)@foreach(['open'=>'Not yet completed','closed'=>'Finally closed'] as $key=>$label)<div><dt>{{ $label }}</dt><dd>{{ number_format($activityStats[$key]) }}</dd></div>@endforeach
@endunless
</dl>
@unless($compactActivity??false)<p class="audit-help">{{ $activityStats['scope'] }} · lifetime totals. Shared audits count for each assigned auditor. Findings raised counts the recorded reporter; “—” means the reporter identity could not be verified.</p>@endunless
@endif
