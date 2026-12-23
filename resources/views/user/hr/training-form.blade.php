@extends('layouts.backend')
@section('content')
@php
    $delivery = old('in_out', $training->inhouse_outside ?? '');
    $types = (array) old('type', array_map('trim', explode(',', (string) ($training->training_type ?? ''))));
    $numbers = array_map('strval', (array) (old('participant_selection') ? old('number', []) : array_filter(array_map('trim', explode(',', (string) ($training->emp_number ?? ''))))));
    $unavailable = array_diff($numbers, $employees->pluck('emp_number')->map(function ($number) { return (string) $number; })->all());
@endphp
<div class="content hr-workspace risk-module-page">
    @include('user.hr.shared.header',['hrTitle'=>$training ? 'Edit training' : 'Schedule training','hrSection'=>'training'])
    <form method="POST" class="hr-form-panel" action="{{ url($training ? '/user/hr/updatetraining' : '/user/hr/trainingsubmit') }}" data-hr-training-form>
        @csrf
        @if($training)<input type="hidden" name="editid" value="{{ $training->id }}">@endif
        <fieldset><legend>Training details</legend><div class="hr-form-grid">
            @foreach(['title'=>['Training title','training_title'],'provider'=>['Trainer','training_provider'],'dur'=>['Duration','training_duration']] as $field=>$item)
                <div class="form-group"><label for="{{ $field }}">{{ $item[0] }} *</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" required maxlength="255" value="{{ old($field, $training->{$item[1]} ?? '') }}"></div>
            @endforeach
            <div class="form-group"><label for="periods">Training date *</label><input class="form-control" type="date" id="periods" name="periods" value="{{ old('periods', $trainingDate) }}" required></div>
            <div class="form-group"><label for="in_out">Delivery *</label><select class="form-control" id="in_out" name="in_out" required><option value="">Select delivery</option>@foreach(['Inhouse'=>'In-house','Outside'=>'External'] as $value=>$label)<option value="{{ $value }}" {{ $delivery === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
            <div class="form-group" data-hr-agency><label for="agency">Training agency <span data-hr-required>*</span></label><input class="form-control" id="agency" name="agency" maxlength="255" value="{{ old('agency', $training->training_agency ?? '') }}"></div>
            <div class="form-group hr-full"><span class="d-block mb-2">Training type</span><div class="hr-rating-options" role="group" aria-label="Training type">
                @foreach(['Induction','On Job','Awareness','Certificate','License','Competitive'] as $type)<label><input type="checkbox" name="type[]" value="{{ $type }}" {{ in_array($type,$types,true) ? 'checked' : '' }}> {{ $type }}</label>@endforeach
            </div></div>
            <div class="form-group hr-full"><label for="benefits">Expected benefits</label><textarea class="form-control" id="benefits" name="benefits" rows="4" maxlength="2000">{{ old('benefits', $training->benefits ?? '') }}</textarea></div>
        </div></fieldset>
        <fieldset><legend>Participants</legend>
            <label for="number">Employees{{ $training ? '' : ' *' }}</label>
            <input type="hidden" name="participant_selection" value="1">
            <select class="form-control" id="number" name="number[]" data-people-select data-placeholder="Search employee name or number" multiple {{ $training ? '' : 'required' }}>
                @foreach($employees as $employee)
                    <option value="{{ $employee->emp_number }}" {{ in_array((string) $employee->emp_number,$numbers,true) ? 'selected' : '' }}>{{ $employee->emp_name }} · {{ $employee->emp_number }}{{ $employee->department_label ? ' · '.$employee->department_label : '' }}</option>
                @endforeach
                @foreach($unavailable as $number)<option value="{{ $number }}" selected>{{ $number }} · Employee unavailable</option>@endforeach
            </select>
        </fieldset>
        <div class="hr-form-actions"><a class="btn btn-outline-secondary" href="{{ url('/user/hrtmgmt') }}">Cancel</a><button class="btn btn-primary" type="submit">{{ $training ? 'Save changes' : 'Schedule training' }}</button></div>
    </form>
</div>
@endsection
