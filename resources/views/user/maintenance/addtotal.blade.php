@extends('layouts.multiselect')
@section('content')
@include('shared.forms.assets')
@include('shared.forms.field-feedback')
@php
    $frequencies = ['Weekly','Monthly','Bimonthly','Quarterly','6 Month','Yearly','2 year'];
    $conditions = ['Excellent','Good','Satisfactory','Poor performance','Damaged'];
@endphp
<div class="content cgbod-form risk-module-page module-form-workspace module-workflow-page">
    @include('user.maintenance._workspace-header', ['maintenanceTitle' => 'Add equipment', 'maintenanceSection' => 'equipment'])
    <form class="cgbod-form-card p-3 p-md-4" method="POST" action="{{ url('/user/maintenance/totalsubmit') }}" data-inline-validation novalidate>
        @csrf
        @include('shared.forms.validation-summary')
        <fieldset>
            <legend>Equipment details</legend>
            <div class="module-form-grid">
                <div class="form-group"><label for="department">Department</label><select id="department" name="department" class="form-control"><option value="">Select department</option>@foreach($departments as $department)<option value="{{ $department->departmentname }}" {{ old('department') === $department->departmentname ? 'selected' : '' }}>{{ $department->departmentname }}</option>@endforeach</select></div>
                <div class="form-group"><label for="type">Equipment types *</label><select id="type" name="type[]" class="form-control" multiple required>@foreach(['Mechanical','Electrical','Instrumentation'] as $type)<option {{ in_array($type,(array) old('type',[]),true) ? 'selected' : '' }}>{{ $type }}</option>@endforeach</select></div>
                @foreach(['location'=>'Location or area','serial'=>'Serial number','make'=>'Make or model'] as $field=>$label)
                    <div class="form-group"><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" class="form-control"></div>
                @endforeach
                <div class="form-group module-full"><label for="desc">Equipment description</label><textarea id="desc" name="desc" rows="3" class="form-control">{{ old('desc') }}</textarea></div>
            </div>
        </fieldset>
        <fieldset class="mt-4">
            <legend>Maintenance and testing</legend>
            <div class="module-form-grid">
                @foreach(['quest'=>'Reading-based equipment','question2'=>'Scheduled testing required','question1'=>'Preventive maintenance required'] as $field=>$label)
                    <div class="form-group"><label for="{{ $field }}">{{ $label }} *</label><select class="form-control" id="{{ $field }}" name="{{ $field }}" required><option value="">Choose an option</option><option value="1" {{ old($field) === '1' ? 'selected' : '' }}>Yes</option><option value="2" {{ old($field) === '2' ? 'selected' : '' }}>No</option></select></div>
                @endforeach
                <div class="form-group" data-show-when="quest"><label for="readfreq">Reading frequency</label><input class="form-control" id="readfreq" name="readfreq" value="{{ old('readfreq') }}"></div>
            </div>
        </fieldset>
        @foreach(['question2'=>['Testing','testfreq','testby','lasttestdate','testschedule','testcondition'],'question1'=>['Preventive maintenance','freq','pmby','lastdate','schedule','condition']] as $trigger=>[$heading,$frequency,$person,$last,$next,$condition])
            <fieldset class="mt-4" data-show-when="{{ $trigger }}">
                <legend>{{ $heading }}</legend>
                <div class="module-form-grid">
                    <div class="form-group"><label for="{{ $frequency }}">Frequency *</label><select class="form-control" id="{{ $frequency }}" name="{{ $frequency }}" data-required-when="{{ $trigger }}"><option value="">Select frequency</option>@foreach($frequencies as $choice)<option {{ old($frequency) === $choice ? 'selected' : '' }}>{{ $choice }}</option>@endforeach</select></div>
                    <div class="form-group"><label for="{{ $person }}">Assigned person *</label><select data-people-select class="form-control" id="{{ $person }}" name="{{ $person }}" data-required-when="{{ $trigger }}"><option value="">Select person</option>@foreach($users as $user)<option value="{{ $user->name }}" {{ old($person) === $user->name ? 'selected' : '' }}>{{ $user->name }}</option>@endforeach</select></div>
                    @foreach([$last=>'Last performed', $next=>'Next scheduled date'] as $field=>$label)
                        <div class="form-group"><label for="{{ $field }}">{{ $label }} *</label><input type="date" class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" data-required-when="{{ $trigger }}"></div>
                    @endforeach
                    <div class="form-group"><label for="{{ $condition }}">Equipment condition *</label><select class="form-control" id="{{ $condition }}" name="{{ $condition }}" data-required-when="{{ $trigger }}"><option value="">Select condition</option>@foreach($conditions as $choice)<option {{ old($condition) === $choice ? 'selected' : '' }}>{{ $choice }}</option>@endforeach</select></div>
                    @if($trigger === 'question2')<div class="form-group"><label for="testno">Test reference number</label><input class="form-control" id="testno" name="testno" value="{{ old('testno') }}"></div>@endif
                </div>
            </fieldset>
        @endforeach
        <div class="module-form-actions"><a class="btn btn-outline-secondary" href="{{ route('maintenance.total') }}">Cancel</a><button class="btn btn-primary" type="submit">Save equipment</button></div>
    </form>
</div>
@endsection
