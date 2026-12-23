@extends('user.elearning.learning-layout')

@section('learning')
<a class="learning-back" href="{{ route('elearning.micro.index') }}">← My Learning</a>
<header class="learning-hero">
    <div>
        <span>{{ $lesson->topic }} · {{ $lesson->minutes }} min</span>
        <h1>{{ $lesson->title }}</h1>
        <p>{{ $lesson->summary }}</p>
    </div>
    <form method="post" action="{{ route('elearning.micro.bookmark', $lesson->id) }}">
        @csrf
        <input type="hidden" name="saved" value="{{ optional($progress)->bookmarked ? 0 : 1 }}">
        <button type="submit" class="learning-button">{{ optional($progress)->bookmarked ? 'Remove bookmark' : 'Save lesson' }}</button>
    </form>
</header>

<div class="learning-reading">
    <article class="learning-panel learning-prose" aria-label="Lesson content">{{ $lesson->body }}</article>
    <section class="learning-panel" aria-labelledby="knowledge-check">
        <h2 id="knowledge-check">Knowledge check</h2>
        @if(optional($progress)->completed_at)
            <p class="learning-complete"><i class="fas fa-check" aria-hidden="true"></i> Lesson completed</p>
        @endif
        @if(data_get(session('micro_result'), 'lesson') === $lesson->id)
            @if(data_get(session('micro_result'), 'correct'))
                <p class="learning-feedback" role="status">Correct. {{ $lesson->feedback }}</p>
            @else
                <p class="learning-feedback" role="status">Try again. Review the lesson and choose another answer.</p>
            @endif
        @endif
        @if($errors->any())<p class="learning-feedback" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('elearning.micro.answer', $lesson->id) }}">
            @csrf
            <fieldset>
                <legend>{{ $lesson->question }}</legend>
                @foreach($lesson->choices as $index => $choice)
                    <label class="learning-choice"><input type="radio" name="choice" value="{{ $index }}" required> {{ $choice }}</label>
                @endforeach
            </fieldset>
            <button type="submit" class="learning-button learning-primary">Check answer</button>
        </form>
    </section>
</div>
@endsection
