@extends('layouts.backend')
@section('assessment-form-page', 'true')
@section('content')
@php
    $editBack = route('enviaspects.all', ['items' => 1]);
    $conditions = ['Emergency' => 'Emergency', 'Non Emergency' => 'Non Emergency'];
@endphp
<div class="content risk-module-page assessment-entry-workspace">
    @include('user.assessment.header', [
        'assessmentModule' => 'Environmental Aspects',
        'assessmentTitle' => 'Edit aspects',
        'assessmentIcon' => 'clipboard',
        'assessmentBack' => $editBack,
    ])
    <div class="assessment-entry-workspace-body">
        <form class="risk-module-form assessment-entry-form" action="{{ url('user/enviaspects/editrequest_envi') }}" method="post">
            @csrf
            @include('user.assessment.notices')
            @include('shared.forms.section-heading', [
                'headingId' => 'assessment-items-title',
                'number' => '01',
                'title' => 'Aspects and significance',
                'description' => 'Update the impact and existing controls, then check the five significance factors.',
            ])
            @foreach($data as $rowIndex => $record)
                <section class="assessment-edit-item" aria-labelledby="assessment-edit-item-{{ $rowIndex }}">
                    <h3 class="h5" id="assessment-edit-item-{{ $rowIndex }}">Aspect #{{ $loop->iteration }}{{ $record->enviaspects ? ': '.$record->enviaspects : '' }}</h3>
                    <input type="hidden" name="slno[]" value="{{ $record->slno }}">
                    <div class="assessment-edit-columns">
                        <div class="assessment-edit-fields">
                            @include('user.assessment.edit-field', ['fieldName' => 'aspects[]', 'fieldLabel' => 'Environmental aspect', 'fieldValue' => $record->enviaspects, 'fieldRequired' => true])
                            @include('user.assessment.edit-field', ['fieldName' => 'er[]', 'fieldLabel' => 'Operating condition', 'fieldValue' => trim($record->ER), 'fieldOptions' => $conditions])
                            @include('user.assessment.edit-field', ['fieldName' => 'potential[]', 'fieldLabel' => 'Potential impact', 'fieldValue' => $record->potential, 'fieldMultiline' => true])
                            @include('user.assessment.edit-field', ['fieldName' => 'control[]', 'fieldLabel' => 'Existing controls', 'fieldValue' => $record->control, 'fieldMultiline' => true])
                        </div>
                        <div class="assessment-entry-scoring">
                            <h4 class="h6">Significance assessment</h4>
                            <div class="assessment-edit-fields">
                                @foreach(['A' => 'Probability', 'B' => 'Consequence', 'C' => 'Regulatory weight', 'D' => 'Quantity', 'E' => 'Control weight'] as $key => $label)
                                    @include('user.assessment.edit-field', ['fieldName' => $key.'[]', 'fieldLabel' => $label, 'fieldValue' => trim($record->$key), 'fieldOptions' => $significanceOptions[$key], 'fieldRequired' => true])
                                @endforeach
                            </div>
                            <div class="assessment-matrix-compact">
                                @include('user.assessment.matrix', ['environmental' => true, 'compactMatrix' => true])
                            </div>
                            @if(!empty($record->standard_visual))
                                <div class="assessment-edit-illustration">
                                    @include('user.assessment.hazard-image', ['environmental' => true])
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @endforeach
            @include('user.assessment.edit-actions')
        </form>
    </div>
</div>
@endsection
