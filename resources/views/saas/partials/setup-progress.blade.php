@php($setup = \App\Tenancy\TenantSetupProgress::describe($setupTenant, $setupOperation ?? null))
@if(in_array($setup['state'], ['queued', 'running', 'failed'], true))
<div class="saas-setup {{ $setup['state'] === 'failed' ? 'saas-setup-failed' : '' }}" data-setup-state="{{ $setup['state'] }}">
    @if($setup['state'] === 'failed')<span class="saas-status saas-status-failed">Failed</span>@endif
    <div class="saas-setup-bar" role="progressbar" aria-label="Workspace setup progress" aria-valuemin="0" aria-valuemax="{{ $setup['max'] }}" aria-valuenow="{{ $setup['progress'] }}" aria-valuetext="{{ $setup['label'] }}, stage {{ $setup['progress'] }} of {{ $setup['max'] }}"><span style="width: {{ round($setup['progress'] / $setup['max'] * 100, 2) }}%"></span></div>
    <small class="saas-setup-label">{{ $setup['state'] === 'failed' ? 'Stopped: ' . lcfirst($setup['label']) : $setup['label'] }}</small>
    @if($setup['state'] === 'failed')<small class="d-block text-danger">Operator review required.</small>@endif
</div>
@endif
