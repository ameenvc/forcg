@extends('layouts.backend')
@section('content')
<div class="content hr-workspace risk-module-page">
    @include('user.hr.shared.header',['hrTitle'=>'Evaluate training','hrSection'=>'training'])
    <form method="POST" class="hr-form-panel" action="{{ url('/user/hr/evalqs') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $training->id }}">
        <h2>{{ $training->training_title }}</h2>
        <p class="text-muted">{{ \App\Helpers\SafetyDisplay::date($training->periods) }} · {{ $training->training_provider ?: 'Trainer unavailable' }}</p>
        @forelse($questions as $question)
            <fieldset><legend>{{ $question->item }}</legend><div class="hr-rating-options">
                @foreach(['0'=>'Poor','0.1'=>'Satisfactory','0.2'=>'Good','0.3'=>'Outstanding'] as $score=>$label)
                    <label><input type="radio" name="qstn[{{ $question->id }}]" value="{{ $score }}" required {{ (string) old('qstn.'.$question->id, '') === (string) $score ? 'checked' : '' }}> {{ $label }}</label>
                @endforeach
            </div></fieldset>
        @empty
            <p>No evaluation questions are configured.</p>
            @if($canManageQuestions)<a href="{{ url('/user/hr/addqstn') }}">Add evaluation questions</a>@endif
        @endforelse
        <div class="hr-form-actions"><a class="btn btn-outline-secondary" href="{{ url('/user/hrtmgmt') }}">Back to schedule</a>@if($questions->isNotEmpty())<button class="btn btn-primary" type="submit">Save evaluation</button>@endif</div>
    </form>
</div>
@endsection
