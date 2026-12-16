@extends('saas.layout')
@section('title', 'Cloudflare DNS · CGBOD')
@section('content')
<div class="saas-settings">
<form method="post" action="{{ route('saas.cloudflare.save') }}">@csrf<fieldset {{ auth('superadmin')->user()->canPlatform('dns.configure') ? '' : 'disabled' }}>
<section class="block block-rounded">
    <div class="saas-settings-section">
        <div class="saas-settings-head"><h2>Zone and API token</h2><span class="saas-status {{ $configured ? 'saas-status-active' : 'saas-status-pending' }}">{{ $configured ? 'Token saved' : 'Not configured' }}</span></div>
        <p class="saas-settings-help">Tenant domain <strong>{{ config('tenancy.base_domain') }}</strong>. Use a Cloudflare API token with <strong>Zone: Read</strong> and <strong>DNS: Edit</strong>, limited to this zone.</p>
        <div class="row"><div class="col-md-6 mb-3"><label class="form-label" for="cf-zone">Cloudflare zone ID</label><input id="cf-zone" class="form-control" name="zone_id" required maxlength="32" value="{{ old('zone_id', $zoneId) }}" autocomplete="off"></div>
        <div class="col-md-6 mb-3"><label class="form-label" for="cf-token">API token {{ $configured ? '(leave blank to keep saved token)' : '' }}</label><input id="cf-token" class="form-control" name="api_token" type="password" {{ $configured ? '' : 'required' }} maxlength="512" autocomplete="new-password"><small class="form-text text-muted">{{ $configured ? 'A token is saved securely. Enter a new token here to replace it.' : 'Stored encrypted. The saved token is never displayed.' }}</small></div></div>
    </div>
    <div class="saas-settings-section">
        <div class="saas-settings-head"><h2>Hosting server targets</h2></div>
        <p class="saas-settings-help">A (IPv4), AAAA (IPv6) or CNAME (ingress hostname) for each location. Leave blank to disable DNS setup there. This routes traffic to existing servers; it does not create them.</p>
        @foreach($nodes as $id => $node)
            <fieldset class="saas-target-tile"><legend>{{ $node['region'] }} · {{ $node['name'] }}</legend><div class="row">
                <div class="col-md-3 mb-3"><label class="form-label" for="cf-type-{{ $id }}">Record type</label><select id="cf-type-{{ $id }}" class="form-select" name="targets[{{ $id }}][type]">@foreach(['A', 'AAAA', 'CNAME'] as $type)<option value="{{ $type }}" {{ old('targets.' . $id . '.type', $targets[$id]['type'] ?? 'A') === $type ? 'selected' : '' }}>{{ $type }}</option>@endforeach</select></div>
                <div class="col-md-6 mb-3"><label class="form-label" for="cf-target-{{ $id }}">Server IP or hostname</label><input id="cf-target-{{ $id }}" class="form-control" name="targets[{{ $id }}][content]" value="{{ old('targets.' . $id . '.content', $targets[$id]['content'] ?? '') }}" placeholder="203.0.113.10 or ingress.example.com" maxlength="253"></div>
                <div class="col-md-3 mb-3"><span class="form-label d-block">Cloudflare proxy</span><input type="hidden" name="targets[{{ $id }}][proxied]" value="0"><div class="form-check form-switch"><input class="form-check-input" id="cf-proxy-{{ $id }}" type="checkbox" role="switch" name="targets[{{ $id }}][proxied]" value="1" {{ old('targets.' . $id . '.proxied', $targets[$id]['proxied'] ?? false) ? 'checked' : '' }}><label class="form-check-label" for="cf-proxy-{{ $id }}">Proxied</label></div><small class="form-text text-muted d-block">Off: DNS only</small></div>
            </div></fieldset>
        @endforeach
    </div>
    <div class="saas-settings-section">
        <div class="saas-settings-head"><h2>Automation</h2></div>
        <input type="hidden" name="automatic" value="0"><div class="mb-3"><div class="form-check form-switch"><input class="form-check-input" id="cf-auto" type="checkbox" role="switch" name="automatic" value="1" {{ old('automatic', $automatic) ? 'checked' : '' }}><label class="form-check-label" for="cf-auto">Automatically assign DNS for new tenants after setup</label></div><small class="form-text text-muted d-block">Each new tenant gets its subdomain record for its assigned hosting location. Server installation and HTTPS are checked separately.</small></div>
    </div>
    <div class="saas-block-foot"><button type="submit" class="btn btn-sm btn-primary">Save Cloudflare settings</button></div>
</section>
</fieldset></form>
<section class="block block-rounded saas-connection-block">
    <div class="saas-settings-section">
        <div class="saas-settings-head"><h2>Connection test</h2><form method="post" action="{{ route('saas.cloudflare.test') }}">@csrf<button class="btn btn-sm btn-alt-primary" type="submit" {{ $configured ? '' : 'disabled' }}>Test Cloudflare connection</button></form></div>
    @if($test && $test['status'])<div class="alert {{ $test['status'] === 'succeeded' ? 'alert-success' : 'alert-danger' }}" role="status"><strong>{{ ucfirst($test['status']) }}</strong> — {{ $test['message'] }}<small class="d-block mt-1">Checked {{ $test['at'] }}</small></div>@else<p class="saas-settings-help">The current configuration has not been tested.</p>@endif
        <p class="saas-settings-help mb-0">Results for each tenant appear under DNS details in the tenant directory. A successful test confirms the Cloudflare record, not global propagation or origin HTTPS. Configure HTTPS on every target server and use Full (strict) when proxying. New tenants get records automatically when automation is on; existing tenants use DNS details → Apply DNS.</p>
    </div>
</section>
</div>
@endsection
@section('hero')
<div class="saas-page-heading"><h1>Cloudflare DNS</h1></div>
@endsection
