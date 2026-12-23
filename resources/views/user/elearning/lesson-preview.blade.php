@extends('user.elearning.learning-layout')

@section('learning')
<a class="learning-back" href="{{ route('elearning.micro.index') }}">← My Learning</a>
<header class="learning-hero">
    <div>
        <span>{{ $lesson['topic'] }} · {{ $lesson['minutes'] }} min</span>
        <h1>{{ $lesson['title'] }}</h1>
        <p>{{ $lesson['summary'] }}</p>
    </div>
</header>
<div class="learning-reading">
    <article class="learning-panel learning-prose" aria-label="Lesson content">{{ $lesson['body'] }}</article>
    <section class="learning-panel" aria-labelledby="starter-question">
        <h2 id="starter-question">Knowledge check</h2>
        <p>{{ $lesson['question'] }}</p>
        <ol>
            @foreach($lesson['choices'] as $choice)
                <li>{{ $choice }}</li>
            @endforeach
        </ol>
        <details>
            <summary>Reveal answer</summary>
            <p>{{ $lesson['choices'][$lesson['answer']] }}</p>
            <p>{{ $lesson['feedback'] }}</p>
        </details>
        <p>Progress tracking will be available after setup.</p>
    </section>
</div>
@endsection
