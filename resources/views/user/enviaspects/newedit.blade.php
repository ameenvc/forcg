@extends('layouts.backend')
@section('assessment-form-page', 'true')
@section('content')
@php($editBack = route('enviaspects.all'))
<div class="content risk-module-page assessment-entry-workspace">
    @include('user.assessment.header', [
        'assessmentModule' => 'Environmental Aspects',
        'assessmentTitle' => 'Edit assessment',
        'assessmentIcon' => 'clipboard',
        'assessmentBack' => $editBack,
    ])
    <div class="assessment-entry-workspace-body">
        @include('user.assessment.notices')
        @foreach($data as $record)
            <form class="risk-module-form assessment-entry-form" action="{{ url('user/enviaspects/editnew') }}" method="post">
                @csrf
                <input type="hidden" name="id" value="{{ $record->Eid }}">
                @include('shared.forms.section-heading', [
                    'headingId' => 'assessment-details-title',
                    'number' => '01',
                    'title' => 'Activity details',
                    'description' => 'Update the assessed activity and where it takes place.',
                ])
                <div class="assessment-edit-fields">
                    @include('user.assessment.edit-field', ['fieldName' => 'activity', 'fieldLabel' => 'Environmental activity', 'fieldValue' => $record->activity, 'fieldRequired' => true])
                    @include('user.assessment.edit-field', ['fieldName' => 'location', 'fieldLabel' => 'Location', 'fieldValue' => $record->location, 'fieldRequired' => true])
                </div>
                @include('user.assessment.edit-actions')
            </form>
        @endforeach
    </div>
</div>
@endsection
