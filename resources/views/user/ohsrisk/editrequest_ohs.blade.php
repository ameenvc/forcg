@extends('layouts.backend')
@section('assessment-form-page', 'true')
@section('content')
@php
    $editBack = url('user/ohsrisk/masterlist'.(!empty($type) ? '/'.$type : '')).'?items=1';
    $activity = collect($data1)->first();
    $conditions = ['Routine' => 'R — Routine', 'Non Routine' => 'NR — Non-routine', 'Emergency' => 'EM — Emergency'];
    $scores = [1 => '1', 2 => '2', 3 => '3', 4 => '4'];
@endphp
<div class="content risk-module-page assessment-entry-workspace">
    @include('user.assessment.header', [
        'assessmentModule' => 'Health & Safety Risk',
        'assessmentTitle' => 'Edit risks',
        'assessmentIcon' => 'clipboard',
        'assessmentBack' => $editBack,
        'assessmentContext' => $activity->activity ?? null,
    ])
    <div class="assessment-entry-workspace-body">
        <form class="risk-module-form assessment-entry-form" action="{{ url('user/ohsrisk/editrequest_ohs') }}" method="post">
            @csrf
            @include('user.assessment.notices')
            @include('shared.forms.section-heading', [
                'headingId' => 'assessment-items-title',
                'number' => '01',
                'title' => 'Hazards and risks',
                'description' => 'Update the hazard and compare the current risk with the expected risk after proposed controls.',
            ])
            @foreach($data2 as $rowIndex => $record)
                <section class="assessment-edit-item" aria-labelledby="assessment-edit-item-{{ $rowIndex }}">
                    <h3 class="h5" id="assessment-edit-item-{{ $rowIndex }}">Hazard #{{ $loop->iteration }}{{ $record->hazards ? ': '.$record->hazards : '' }}</h3>
                    <input type="hidden" name="sno[]" value="{{ $record->id }}">
                    <div class="assessment-edit-columns">
                        <div>
                            <div class="assessment-edit-fields">
                                @include('user.assessment.edit-field', ['fieldName' => 'R_NR_EM[]', 'fieldLabel' => 'Work condition', 'fieldValue' => trim($record->R_NR_EM), 'fieldOptions' => $conditions])
                                @include('user.assessment.edit-field', ['fieldName' => 'hazards[]', 'fieldLabel' => 'Hazard', 'fieldValue' => $record->hazards, 'fieldMultiline' => true])
                                @include('user.assessment.edit-field', ['fieldName' => 'affect[]', 'fieldLabel' => 'Who or what could be harmed', 'fieldValue' => $record->affect, 'fieldMultiline' => true])
                            </div>
                            <h4 class="h6">Controls &amp; actions</h4>
                            <div class="assessment-edit-fields">
                                @foreach(['control' => 'Existing controls', 'additional' => 'Additional controls', 'monitor' => 'Monitoring'] as $key => $label)
                                    @include('user.assessment.edit-field', ['fieldName' => $key.'[]', 'fieldLabel' => $label, 'fieldValue' => $record->$key, 'fieldMultiline' => true])
                                @endforeach
                            </div>
                        </div>
                        <div class="assessment-entry-scoring">
                            <h4 class="h6">Risk assessment</h4>
                            <div class="assessment-edit-fields">
                                @foreach(['OrS' => 'Current severity', 'OrL' => 'Current likelihood', 'RS' => 'Expected residual severity', 'RL' => 'Expected residual likelihood'] as $key => $label)
                                    @include('user.assessment.edit-field', ['fieldName' => $key.'[]', 'fieldLabel' => $label, 'fieldValue' => trim($record->$key), 'fieldOptions' => $scores, 'fieldRequired' => true])
                                @endforeach
                            </div>
                            <div class="assessment-matrix-compact">
                                @include('user.assessment.matrix', ['environmental' => false, 'compactMatrix' => true])
                            </div>
                            @if(!empty($record->standard_visual))
                                <div class="assessment-edit-illustration">
                                    @include('user.assessment.hazard-image', ['environmental' => false])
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
