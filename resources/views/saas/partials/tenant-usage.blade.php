@php
    $usage = $usage ?? null;
    $usageDays = $usage['days'] ?? \App\Tenancy\TenantUsage::days();
    $usageRange = $usageDays[0]->format('M j') . ' – ' . end($usageDays)->format('M j');
    $usageToday = end($usageDays)->toDateString();
    $usageHasGrid = $usage && in_array($usage['state'], ['ok', 'waiting', 'not_started'], true) && ($usage['modules'] || $usage['signin_total'] > 0);
@endphp
<section id="usage" class="block block-rounded saas-section" data-tenant-usage="{{ $usage['state'] ?? 'missing' }}"><div class="block-header block-header-default"><h2 class="block-title">Usage</h2><div class="block-options"><span class="saas-usage-range">Last 7 days · {{ $usageRange }}</span></div></div><div class="block-content">
@if(!$usage || $usage['state'] === 'not_provisioned')
    <p class="saas-usage-empty">Usage appears after the workspace is set up.</p>
@elseif($usage['state'] === 'remote')
    <p class="saas-usage-empty">Usage is stored on the assigned hosting server and can’t be read from this one yet.</p>
@elseif($usage['state'] === 'unavailable')
    <p class="saas-usage-empty">Usage couldn’t be read from the workspace database. Check that the workspace database is available.</p>
@else
    @if($usage['state'] === 'not_started')
        <p class="saas-usage-empty">Usage tracking hasn’t started for this workspace. It starts after the workspace database is updated; earlier usage isn’t available.</p>
    @elseif($usage['state'] === 'waiting')
        <p class="saas-usage-empty">Tracking is on. No module visits have been recorded yet.</p>
    @else
        <p class="saas-usage-summary"><span><strong>{{ number_format($usage['total']) }}</strong> module {{ $usage['total'] === 1 ? 'visit' : 'visits' }}</span><span><strong>{{ count($usage['modules']) }}</strong> {{ count($usage['modules']) === 1 ? 'module' : 'modules' }} used</span><span><strong>{{ $usage['users'] }}</strong> {{ $usage['users'] === 1 ? 'user' : 'users' }}</span>@if($usage['signins'] !== null)<span><strong>{{ $usage['signin_total'] }}</strong> {{ $usage['signin_total'] === 1 ? 'sign-in' : 'sign-ins' }}</span>@endif</p>
        @if(!$usage['modules'])<p class="saas-usage-empty">No module visits in the last 7 days.</p>@endif
    @endif
    @if($usageHasGrid)
    <div class="saas-usage-scroll"><table class="table saas-usage-table">
        <thead><tr><th scope="col">Module</th>@foreach($usageDays as $day)<th scope="col" class="saas-usage-day{{ $day->toDateString() === $usageToday ? ' is-today' : '' }}">@if($day->toDateString() === $usageToday)<span class="saas-usage-today-long">Today</span><span class="saas-usage-today-short">{{ $day->format('D') }}</span>@else<span>{{ $day->format('D') }}</span>@endif<small>{{ $day->format('j') }}</small></th>@endforeach<th scope="col" class="saas-usage-total">Total</th></tr></thead>
        <tbody>@foreach($usage['modules'] as $module)<tr><th scope="row">{{ $module['label'] }}</th>@foreach($module['days'] as $date => $count)<td class="saas-usage-cell" data-level="{{ \App\Tenancy\TenantUsage::level($count, $usage['max']) }}" title="{{ $module['label'] }}, {{ \Carbon\Carbon::parse($date)->format('D M j') }}: {{ $count }}"><span>{{ $count ?: '·' }}</span></td>@endforeach<td class="saas-usage-total">{{ $module['total'] }}</td></tr>@endforeach</tbody>
        @if($usage['signins'] !== null)<tfoot><tr><th scope="row">Sign-ins</th>@foreach($usage['signins'] as $date => $count)<td class="saas-usage-cell"><span>{{ $count ?: '·' }}</span></td>@endforeach<td class="saas-usage-total">{{ $usage['signin_total'] }}</td></tr></tfoot>@endif
    </table></div>
    @endif
    @if($usage['state'] === 'ok' && $usage['unused'])<p class="saas-usage-unused"><span>Enabled, no visits this week</span>{{ implode(' · ', $usage['unused']) }}</p>@endif
    <p class="saas-usage-note">Totals only, no names. A visit is opening a module page; repeat pages in the same module within 30 minutes count once.@if($usage['since']) Tracking since {{ $usage['since']->format('M j, Y') }}.@endif Days in {{ $usage['timezone'] }} time.@if($usageHasGrid && $usage['signins'] !== null) Sign-ins come from the workspace login log and may be incomplete.@endif @if($usage['state'] === 'ok' && $usage['untracked'])Not tracked: {{ implode(', ', $usage['untracked']) }}.@endif</p>
@endif
</div></section>
