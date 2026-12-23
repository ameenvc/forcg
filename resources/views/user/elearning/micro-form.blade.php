@extends('user.elearning.learning-layout')

@section('learning')
<a class="learning-back" href="{{ route('elearning.micro.author') }}">← Manage lessons</a>
<header class="learning-hero">
    <h1>{{ $lesson->exists ? 'Edit lesson' : 'Create lesson' }}</h1>
</header>
@if($errors->any())
    <ul class="learning-feedback" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
<form class="learning-panel learning-form" method="post" action="{{ route('elearning.micro.save', $lesson->exists ? [$lesson->id] : []) }}">
    @csrf
    <label>Title <input name="title" value="{{ old('title', $lesson->title) }}" required maxlength="120"></label>
    <div class="learning-actions">
        <label>Topic <input name="topic" value="{{ old('topic', $lesson->topic) }}" required maxlength="60"></label>
        <label>Minutes <input name="minutes" type="number" value="{{ old('minutes', $lesson->minutes ?? 3) }}" required min="1" max="10"></label>
    </div>
    <label>Summary <input name="summary" value="{{ old('summary', $lesson->summary) }}" required maxlength="240"></label>
    <label>Lesson content <textarea name="body" rows="7" required maxlength="6000">{{ old('body', $lesson->body) }}</textarea></label>
    <fieldset>
        <legend>Knowledge check</legend>
        <label>Question <input name="question" value="{{ old('question', $lesson->question) }}" required maxlength="255"></label>
        @for($index = 0; $index < 3; $index++)
            <label>Choice {{ $index + 1 }} <input name="choices[{{ $index }}]" value="{{ old('choices.' . $index, $lesson->choices[$index] ?? '') }}" required maxlength="180"></label>
        @endfor
        <label>Correct choice
            <select name="answer" required>
                <option value="">Choose an answer</option>
                @for($index = 0; $index < 3; $index++)
                    <option value="{{ $index }}" @if((string) old('answer', $lesson->answer) === (string) $index) selected @endif>Choice {{ $index + 1 }}</option>
                @endfor
            </select>
        </label>
        <label>Feedback after a correct answer <input name="feedback" value="{{ old('feedback', $lesson->feedback) }}" required maxlength="255"></label>
    </fieldset>
    <button type="submit" class="learning-button learning-primary">Save lesson</button>
</form>
@endsection
