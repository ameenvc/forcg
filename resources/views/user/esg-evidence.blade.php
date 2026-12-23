@extends('layouts.backend')
@section('css_after')
<link rel="stylesheet" href="{{ asset('css/user/organization-esg.css') }}?v=20261108-1">
@endsection
@section('content')
<div class="content esg-page">
<header class="esg-hero"><div><a class="esg-link" href="{{ url('/user/score') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Organization ESG performance</a><h1><i class="fa fa-leaf" aria-hidden="true"></i> Evidence & emissions</h1><p>Traceable sources, measured activity and documented assurance.</p></div><span class="esg-tag">Private organization register</span></header>
@if(session('msg'))<div class="esg-panel" role="status">{{ session('msg') }}</div>@endif
@if($errors->any())<div class="esg-alert" role="alert"><strong>Please check your submission</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(!$ready)<section class="esg-panel"><h2>Evidence storage setup required</h2><p>The ESG evidence migration must be deployed before records can be saved. Your scorecard remains available.</p></section>@else
<section class="esg-panel"><h2>Emissions inventory <small>tCO₂e</small></h2><p>Internally accepted records only. Totals are grouped by exact reporting period, site, scope and accounting basis. Location-based and market-based Scope 2 are alternatives and must not be added together. Overlapping periods or source activities may still overlap: review source boundaries before aggregation. This is an inventory subtotal, not a complete assured footprint.</p>
@if(count($inventory))<div class="esg-table-wrap"><table><thead><tr><th>Site</th><th>Reporting period</th><th>Scope / basis</th><th>tCO₂e</th><th>Sources</th></tr></thead><tbody>@foreach($inventory as $group)<tr><td>{{ $group['site'] }}</td><td>{{ $group['start'] }} – {{ $group['end'] }}</td><td>Scope {{ $group['scope'] }} · {{ $group['basis'] }}</td><td>{{ number_format($group['total'],6) }}</td><td>{{ $group['count'] }}</td></tr>@endforeach</tbody></table></div>@else<p>No internally accepted emissions records yet. Submit source activity below, then have a different authorized reviewer assess it.</p>@endif</section>
<section class="esg-panel"><details @if($errors->any()) open @endif><summary><strong><i class="fa fa-plus" aria-hidden="true"></i> Add evidence, emissions activity or external rating</strong></summary><p>All submissions start as Pending. A supporting document is required. Factors must be in kgCO₂e per activity unit; use a published factor for the correct geography, year and scope. No default factor is assumed.</p>
<form id="esg-source-form" method="post" action="{{ url('/user/score/evidence') }}" enctype="multipart/form-data" class="esg-form">@csrf
<div class="esg-fields">
<label>Record type<select name="kind" required>@foreach(['evidence'=>'Evidence document','emission'=>'Emissions activity','rating'=>'External rating'] as $value=>$label)<option value="{{ $value }}" {{ old('kind')===$value?'selected':'' }}>{{ $label }}</option>@endforeach</select></label>
<label>Title / activity<input name="title" value="{{ old('title') }}" maxlength="190" required></label>
<label>Site / organization boundary<input name="site" value="{{ old('site') }}" maxlength="190" required placeholder="e.g. Plant A · owned operations"></label>
<label>Pillar<select name="pillar" required>@foreach(['E'=>'Environmental','S'=>'Social','G'=>'Governance'] as $v=>$label)<option value="{{ $v }}" {{ old('pillar')===$v?'selected':'' }}>{{ $label }}</option>@endforeach</select></label>
<label>Period start<input type="date" name="period_start" value="{{ old('period_start') }}" required></label><label>Period end<input type="date" name="period_end" value="{{ old('period_end') }}" max="{{ now()->format('Y-m-d') }}" required></label>
<label>Source reference<input name="source_reference" value="{{ old('source_reference') }}" required maxlength="500" placeholder="Invoice, report or source record identifier"></label>
<label>Supporting document<input type="file" name="document" accept="application/pdf,image/jpeg,image/png" required><small>PDF, JPG or PNG · up to 10 MB · stored privately</small></label>
</div>
<fieldset data-esg-kind="emission"><legend>Emissions activity</legend><div class="esg-fields">
<label>Scope<select name="scope"><option value="">Choose scope</option>@foreach([1,2,3] as $scope)<option value="{{ $scope }}" {{ old('scope')==$scope?'selected':'' }}>Scope {{ $scope }}</option>@endforeach</select></label>
<label>Accounting basis<select name="basis"><option value="">Choose basis</option>@foreach(['direct'=>'Direct (Scope 1 / 3)','location'=>'Location-based (Scope 2)','market'=>'Market-based (Scope 2)'] as $v=>$label)<option value="{{ $v }}" {{ old('basis')===$v?'selected':'' }}>{{ $label }}</option>@endforeach</select></label>
<label>Activity quantity<input type="number" min="0" step="any" name="quantity" value="{{ old('quantity') }}"></label><label>Activity unit<input name="unit" value="{{ old('unit') }}" placeholder="kWh, litres, kg, tonne-km" maxlength="40"></label>
<label>Factor (kgCO₂e / activity unit)<input type="number" min="0" step="any" name="factor" value="{{ old('factor') }}"></label><label>Factor publication / year / geography<input name="factor_reference" value="{{ old('factor_reference') }}" maxlength="500"></label>
</div><p><output id="esg-emission-estimate" aria-live="polite">Calculated estimate: — tCO₂e</output><br>tCO₂e = quantity × factor ÷ 1,000. Include the Scope 3 category in the title/source reference. The reviewer checks unit compatibility, boundaries and factor provenance.</p></fieldset>
<fieldset data-esg-kind="rating"><legend>External rating</legend><div class="esg-fields"><label>Rating provider<input name="provider" value="{{ old('provider') }}" maxlength="190"></label><label>Published rating<input name="rating" value="{{ old('rating') }}" maxlength="100" placeholder="Exact provider value / grade"></label><label>Provider scale / methodology<input name="scale" value="{{ old('scale') }}" maxlength="100" placeholder="e.g. 0–100, methodology version"></label></div><p>Provider ratings retain their original scale and are not converted into the internal readiness score.</p></fieldset>
<div class="esg-actions"><button class="esg-button" type="submit">Submit for review</button><a class="esg-button" href="{{ url('/user/score') }}">Back to scorecard</a></div>
</form></details></section>
<section class="esg-panel"><details><summary><strong><i class="fa fa-upload" aria-hidden="true"></i> Import provider / activity CSV</strong></summary><p>Up to 100 rows per import. Use the exact template headers and attach the source document covering these records. Imports are atomic and always Pending; they never assert provider verification. The template factor is illustrative and must be replaced.</p><a class="esg-link" href="{{ url('/user/score/evidence/template') }}">Download CSV template</a><form method="post" action="{{ url('/user/score/evidence/import') }}" enctype="multipart/form-data" class="esg-form">@csrf<div class="esg-fields"><label>CSV file<input type="file" name="csv" accept=".csv,text/csv" required></label><label>Supporting source document<input type="file" name="document" accept="application/pdf,image/jpeg,image/png" required></label></div><button class="esg-button" type="submit">Import for review</button></form></details></section>
<section class="esg-panel" id="esg-evidence-register"><h2>Evidence register</h2>
<form class="esg-form mb-3" method="get" action="{{ route('esg.evidence.index') }}">
    <div class="esg-fields">
        <label>Status
            <select name="status">
                <option value="">All statuses</option>
                @foreach(['pending', 'accepted', 'rejected', 'withdrawn'] as $status)
                    <option value="{{ $status }}" @if(($filters['status'] ?? '') === $status) selected @endif>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label>Record type
            <select name="kind">
                <option value="">All types</option>
                @foreach(['evidence' => 'Evidence document', 'emission' => 'Emissions activity', 'rating' => 'External rating'] as $value => $label)
                    <option value="{{ $value }}" @if(($filters['kind'] ?? '') === $value) selected @endif>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <button class="btn btn-sm btn-primary" type="submit">Apply filters</button>
</form>
<p>Pending → internally accepted or rejected. External assurance is labelled only when an authorized reviewer records the provider, reference and assurance report. It is not a live confirmation from the provider. Scores remain separate.</p>
@forelse($records as $record) @php($payload=json_decode($record->payload,true))
<article class="esg-record"><div class="esg-panel-heading"><div><span class="esg-tag">{{ ucfirst($record->kind) }} · {{ $payload['pillar'] }}</span><h2>{{ $record->title }}</h2><p>{{ $record->site }} · {{ $record->period_start }} – {{ $record->period_end }}</p></div><span class="esg-tag">{{ $record->status==='accepted'?'Internally accepted':ucfirst($record->status) }}</span></div>
<p>Source: {{ $record->source_reference }}</p>
@if($record->kind==='emission')<p><strong>{{ number_format($payload['tco2e'],6) }} tCO₂e</strong> · Scope {{ $payload['scope'] }} / {{ $payload['basis'] }} · {{ $payload['quantity'] }} {{ $payload['unit'] }} × {{ $payload['factor'] }} kgCO₂e/{{ $payload['unit'] }} ÷ 1,000<br>Factor source: {{ $payload['factor_reference'] }}</p>@endif
@if($record->kind==='rating')<p><strong>{{ $payload['provider'] }}: {{ $payload['rating'] }}</strong> · Original scale: {{ $payload['scale'] }}</p>@endif
<div class="esg-actions"><a class="esg-link" href="{{ url('/user/score/evidence/'.$record->id.'/download') }}">Download source <i class="fa fa-download" aria-hidden="true"></i></a>@if($record->status==='accepted' && $record->assurance_path)<a class="esg-link" href="{{ url('/user/score/evidence/'.$record->id.'/download') }}?assurance=1">External assurance recorded: {{ $record->assurance_provider }}</a>@endif</div>
<details><summary>Traceability & review</summary>@foreach($events->get($record->id,collect()) as $event)<p>{{ ucfirst($event->event) }} · {{ $event->actor }} · {{ $event->created_at }}<br>{{ $event->note }}</p>@endforeach<p>Submitted by {{ $record->submitted_by }} · {{ $record->created_at }}<br>Source SHA-256: <span class="esg-hash">{{ $record->file_hash }}</span></p>@if($record->reviewed_at)<p>{{ $record->status }} by {{ $record->reviewed_by }} · {{ $record->reviewed_at }}<br>{{ $record->review_note }}</p>@endif @if($record->assurance_path)<p>Assurance provider: {{ $record->assurance_provider }}<br>Report reference: {{ $record->assurance_reference }}</p>@endif</details>
@if($canReview && $record->status==='pending' && $record->submitted_by!==$actor)<details><summary>Review submission</summary><form method="post" action="{{ url('/user/score/evidence/'.$record->id.'/review') }}" enctype="multipart/form-data" class="esg-form">@csrf<div class="esg-fields"><label>Decision<select name="decision" required><option value="">Choose decision</option><option value="accepted">Internally accept</option><option value="rejected">Reject</option></select></label><label>Review notes<textarea name="note" required maxlength="2000"></textarea></label><label>External assurance provider (optional)<input name="assurance_provider" maxlength="190"></label><label>Assurance report reference<input name="assurance_reference" maxlength="500"></label><label>Assurance report PDF<input type="file" name="assurance" accept="application/pdf"></label></div><p>Accept only after checking source authenticity, scope, period, activity units, duplicates and factor provenance. Record external assurance only when the report covers this specific record and reporting boundary.</p><button class="esg-button" type="submit">Record review</button></form></details>@endif
@if($record->status!=='withdrawn' && ($canReview || $record->submitted_by===$actor))<details><summary>Withdraw this record</summary><form method="post" action="{{ url('/user/score/evidence/'.$record->id.'/withdraw') }}" class="esg-form">@csrf<label>Reason for withdrawal<textarea class="esg-withdraw-note" name="note" required maxlength="2000"></textarea></label><p>The source and history will remain. Accepted inventory totals will exclude this record. Submit corrections with a new revision reference.</p><button class="esg-button" type="submit">Withdraw record</button></form></details>@endif
</article>@empty<p>No evidence records yet.</p>@endforelse
{{ $records->links() }}
</section>
<section class="esg-panel"><h2>Provider connections</h2><p>CSV imports are available now. Live carbon-accounting and ESG-rating APIs require the selected provider's supported API, licensed access and server-side credentials. No provider is connected automatically. Source data and external assurance remain separate from internal readiness calculations.</p></section>
@endif
</div>
<script defer src="{{ asset('js/esg-evidence.js') }}?v=20261106-1"></script>
@endsection
