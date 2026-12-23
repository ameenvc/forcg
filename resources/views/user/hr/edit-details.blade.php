@extends('layouts.backend')
@section('content')
<div class="content hr-workspace risk-module-page">
    @include('user.hr.shared.header',['hrTitle'=>$training ? 'Edit training details' : 'Edit job details','hrSection'=>$training ? 'training' : 'jobs'])
    <form method="POST" class="hr-form-panel" action="{{ url($training ? '/user/hr/editmrtraining' : '/user/hr/editmrjob') }}">
        @csrf
        @foreach($records as $record)
            <fieldset><legend>{{ $training ? $record->training_title : $record->position_title }}</legend><div class="hr-form-grid">
                <input type="hidden" name="sno[]" value="{{ $record->id }}">
                @foreach(($training ? ['title'=>['Training title','training_title'],'name'=>['Trainer','training_provider'],'dur'=>['Duration','training_duration'],'date'=>['Training date','edit_date'],'ben'=>['Expected benefits','benefits']] : ['pos'=>['Position title','position_title'],'title'=>['Job code','job_code'],'name'=>['Reports to','reports_to'],'dur'=>['Prepared / revised','edit_date']]) as $field=>$item)
                    @php($inputId = 'hr-'.$field.'-'.$record->id)
                    <div class="form-group {{ $field === 'ben' ? 'hr-full' : '' }}"><label for="{{ $inputId }}">{{ $item[0] }}</label>
                        @if($field === 'ben')
                            <textarea rows="4" class="form-control" id="{{ $inputId }}" name="{{ $field }}[]" maxlength="2000">{{ old($field.'.'.$loop->parent->index, $record->{$item[1]}) }}</textarea>
                        @else
                            <input type="{{ $item[1] === 'edit_date' ? 'date' : 'text' }}" class="form-control" id="{{ $inputId }}" name="{{ $field }}[]" maxlength="255" value="{{ old($field.'.'.$loop->parent->index, $record->{$item[1]}) }}" required>
                        @endif
                    </div>
                @endforeach
            </div></fieldset>
        @endforeach
        <div class="hr-form-actions"><a class="btn btn-outline-secondary" href="{{ url($training ? '/user/hrtmgmt' : '/user/hrjmgmt') }}">Cancel</a><button type="submit" class="btn btn-primary">Save changes</button></div>
    </form>
</div>
@endsection
