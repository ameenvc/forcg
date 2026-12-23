@extends('layouts.backend')
@section('content')
@php
    $jobFields = ['pos_title'=>'position_title','report'=>'reports_to','dept'=>'dept','code'=>'job_code','respo'=>'responsibilities','auth'=>'job_authorities','account'=>'accountabilities','hse'=>'hse','internal'=>'internal','external'=>'external','qual'=>'min_qual','skills'=>'training_skills','exp'=>'min_exp'];
    $jobValue = function ($field) use ($job, $jobFields) { return old($field, $job->{$jobFields[$field]} ?? ''); };
@endphp
<div class="content hr-workspace risk-module-page">
    @include('user.hr.shared.header',['hrTitle'=>$job ? 'Edit job description' : 'Add job description','hrSection'=>'jobs'])
    <form method="POST" class="hr-form-panel" action="{{ $job ? route('hr.jobs.update',$job) : url('/user/hr/jobsubmit') }}">
        @csrf
        @if($job)@method('PATCH')@endif
        <fieldset><legend>Role and reporting</legend><div class="hr-form-grid">
            <div class="form-group"><label for="pos_title">Position title *</label><input class="form-control" id="pos_title" name="pos_title" value="{{ $jobValue('pos_title') }}" maxlength="255" required></div>
            <div class="form-group"><label for="report">Reports to *</label><input class="form-control" id="report" name="report" value="{{ $jobValue('report') }}" maxlength="255" required></div>
            <div class="form-group"><label for="dept">Department *</label><select class="form-control" id="dept" name="dept" required><option value="">Select a department</option>@foreach($departments as $department)<option value="{{ $department->id }}" {{ (string) $jobValue('dept') === (string) $department->id ? 'selected' : '' }}>{{ $department->departmentname }}</option>@endforeach</select></div>
            <div class="form-group"><label for="code">Job code @unless($automaticCode)*@endunless</label><input class="form-control" id="code" name="code" maxlength="255" @if($automaticCode) placeholder="Assigned when saved" readonly @else value="{{ $jobValue('code') }}" required @endif></div>
        </div></fieldset>
        <fieldset><legend>Responsibilities and working relationships</legend><div class="hr-form-grid">
            @foreach(['respo'=>'Responsibilities','auth'=>'Authorities','account'=>'Accountabilities','hse'=>'HSE responsibilities'] as $field=>$label)
                <div class="form-group"><label for="{{ $field }}">{{ $label }}{{ $field === 'respo' ? ' *' : '' }}</label><textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="4" maxlength="2000" {{ $field === 'respo' ? 'required' : '' }}>{{ $jobValue($field) }}</textarea></div>
            @endforeach
            @foreach(['internal'=>'Internal relationships','external'=>'External relationships'] as $field=>$label)
                <div class="form-group"><label for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" maxlength="255" value="{{ $jobValue($field) }}"></div>
            @endforeach
        </div></fieldset>
        <fieldset><legend>Qualifications and experience</legend><div class="hr-form-grid">
            @foreach(['qual'=>'Minimum qualifications','skills'=>'Training and skills','exp'=>'Minimum experience'] as $field=>$label)
                <div class="form-group"><label for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" maxlength="255" value="{{ $jobValue($field) }}"></div>
            @endforeach
        </div></fieldset>
        <div class="hr-form-actions"><a class="btn btn-outline-secondary" href="{{ route('hr.register') }}">Cancel</a><button class="btn btn-primary" type="submit">Save job description</button></div>
    </form>
</div>
@endsection
