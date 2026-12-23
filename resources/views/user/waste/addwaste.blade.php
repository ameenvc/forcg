@extends('layouts.multiselect')
@section('content')
@include('shared.forms.assets')
@include('shared.forms.field-feedback')
<div class="content cgbod-form risk-module-page module-form-workspace module-workflow-page">
    @include('user.waste._workspace-header', ['wasteTitle' => 'Request waste transfer', 'wasteSection' => 'transfers'])
    @if(session('msg') || session('errmsg'))
        <div class="alert {{ session('errmsg') ? 'alert-danger' : 'alert-success' }}" role="status">{{ session('errmsg') ?: session('msg') }}</div>
    @endif
    <form class="cgbod-form-card p-3 p-md-4" method="POST" action="{{ url('/user/waste/insertwasterequest') }}" data-inline-validation novalidate>
        @csrf
        @include('shared.forms.validation-summary')
        <input type="hidden" name="wasteid" value="{{ $waste->id }}">
        <input type="hidden" name="unit" value="{{ $waste->unit }}">
        <fieldset>
            <legend>Transfer details</legend>
            <div class="module-form-grid">
                @foreach(['request_num'=>['Request number',$reportnum],'requestedby'=>['Requested by',$requestedby],'itemcode'=>['Item code',$waste->waste_code],'itemname'=>['Item name',$waste->waste_name],'type'=>['Waste type',$waste->waste_type],'date'=>['Request date',today()->toDateString()]] as $field=>[$label,$value])
                    <div class="form-group"><label for="{{ $field }}">{{ $label }}</label><input class="form-control" type="{{ $field === 'date' ? 'date' : 'text' }}" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}" readonly></div>
                @endforeach
                <div class="form-group"><label for="dept">Department *</label><select required class="form-control" id="dept" name="dept"><option value="">Select department</option>@foreach($departments as $department)<option value="{{ $department->id }}" {{ (string) old('dept',$wdept) === (string) $department->id ? 'selected' : '' }}>{{ $department->departmentname }}</option>@endforeach</select></div>
                <div class="form-group"><label for="qty">Quantity{{ $waste->unit ? ' ('.$waste->unit.')' : '' }} *</label><input type="number" class="form-control" id="qty" name="qty" inputmode="decimal" min="0.01" max="999999.99" step="0.01" value="{{ old('qty') }}" required>@error('qty')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="form-group module-full"><label for="use">Reusable parts and handling notes *</label><textarea class="form-control" id="use" name="use" rows="3" required>{{ old('use') }}</textarea></div>
            </div>
        </fieldset>
        <fieldset class="mt-4">
            <legend>Review and approval</legend>
            <div class="module-form-grid">
                <div class="form-group"><label for="rev">Reviewers *</label><select data-people-select class="form-control" id="rev" name="rev[]" multiple required>@foreach($rev as $person)<option value="{{ $person->email }}" {{ in_array($person->email,(array) old('rev',[]),true) ? 'selected' : '' }}>{{ $person->name }}</option>@endforeach</select></div>
                <div class="form-group"><label for="appr">Approver *</label><select data-people-select class="form-control" id="appr" name="appr" required><option value="">Select approver</option>@foreach($appr as $person)<option value="{{ $person->email }}" {{ old('appr') === $person->email ? 'selected' : '' }}>{{ $person->name }}</option>@endforeach</select></div>
            </div>
            @if(count($targets))
                <details class="mt-3"><summary>View approval thresholds</summary><div class="table-responsive mt-2"><table class="table risk-module-table"><thead><tr><th>Item</th><th>Quantity</th><th>Approver</th></tr></thead><tbody>@foreach($targets as $target)<tr><td>{{ $target->items }}</td><td>{{ $target->qty }}</td><td>{{ optional($target->approver)->name ?: '—' }}</td></tr>@endforeach</tbody></table></div></details>
            @endif
        </fieldset>
        <div class="module-form-actions"><a class="btn btn-outline-secondary" href="{{ route('waste.register') }}">Cancel</a><button class="btn btn-primary" type="submit">Submit transfer request</button></div>
    </form>
</div>
@endsection
