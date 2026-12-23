@extends('user.elearning.learning-layout')

@section('learning')
<header class="learning-hero">
    <div>
        <h1>My Learning</h1>
        <p>Read the ISO starter lessons. Bookmarks and progress tracking will be available after setup.</p>
    </div>
    @if($coursesEnabled)<a class="learning-button" href="{{ route('elearning.courses') }}">Full courses</a>@endif
    <a class="learning-button" href="{{ route('elearning.micro.assigned') }}">Assigned courses</a>
</header>
<div class="learning-grid">
    @foreach($starterLessons as $slug => $lesson)
        <article class="learning-card">
            <span class="learning-topic">{{ $lesson['topic'] }}</span>
            <h2><a href="{{ route('elearning.micro.preview', $slug) }}">{{ $lesson['title'] }}</a></h2>
            <p>{{ $lesson['summary'] }}</p>
            <div class="learning-card-meta">{{ $lesson['minutes'] }} min</div>
        </article>
    @endforeach
</div>
@endsection
