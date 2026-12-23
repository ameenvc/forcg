@extends('user.elearning.learning-layout')

@section('learning')
<header class="learning-hero">
    <div>
        <h1>My Learning</h1>
        <p>Build practical skills one short lesson at a time.</p>
        <div class="learning-actions">
            <a class="learning-button" href="{{ route('elearning.micro.assigned') }}">Assigned courses</a>
            @if($coursesEnabled)<a class="learning-button" href="{{ route('elearning.courses') }}">Full courses</a>@endif
            @if($canAuthor)<a class="learning-button" href="{{ route('elearning.micro.author') }}">Manage lessons</a>@endif
        </div>
    </div>
    <div class="learning-hero-progress">
        @include('shared.module-progress', [
            'percent' => round(100 * $counts['completed'] / max(1, $counts['all'])),
            'caption' => $counts['completed'].' of '.$counts['all'].' lessons complete',
            'label' => 'Learning progress',
        ])
    </div>
</header>

<section aria-labelledby="lesson-catalog">
    <div class="learning-toolbar">
        <div>
            <h2 id="lesson-catalog">Microlearning</h2>
            <nav class="learning-tabs" aria-label="Filter lessons">
                @foreach(['all' => 'All lessons', 'saved' => 'Saved', 'completed' => 'Completed'] as $key => $label)
                    <a href="{{ route('elearning.micro.index', ['view' => $key, 'q' => $search]) }}"
                        @if($tab === $key) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] }}</span></a>
                @endforeach
            </nav>
        </div>
        <form method="get" action="{{ route('elearning.micro.index') }}" role="search" class="learning-actions">
            <input type="hidden" name="view" value="{{ $tab }}">
            <label class="sr-only" for="learning-search">Search by title or topic</label>
            <input id="learning-search" name="q" type="search" maxlength="100" placeholder="Search title or topic" value="{{ $search }}">
            <button type="submit" class="learning-button">Search</button>
        </form>
    </div>

    @if($errors->any())
        <p class="learning-feedback" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="learning-grid">
        @forelse($lessons as $lesson)
            <article class="learning-card">
                <div class="learning-card-top">
                    <span class="learning-topic">{{ $lesson->topic }}</span>
                    <form method="post" action="{{ route('elearning.micro.bookmark', $lesson->id) }}">
                        @csrf
                        <input type="hidden" name="saved" value="{{ $lesson->bookmarked ? 0 : 1 }}">
                        <button type="submit" class="learning-icon" aria-label="{{ $lesson->bookmarked ? 'Remove saved lesson' : 'Save lesson' }}: {{ $lesson->title }}">
                            <i class="{{ $lesson->bookmarked ? 'fas' : 'far' }} fa-bookmark" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
                <h3><a href="{{ route('elearning.micro.show', $lesson->id) }}">{{ $lesson->title }}</a></h3>
                <p>{{ $lesson->summary }}</p>
                <div class="learning-card-meta">
                    <span><i class="far fa-clock" aria-hidden="true"></i> {{ $lesson->minutes }} min</span>
                    @if($lesson->completed_at)<span class="learning-complete"><i class="fas fa-check" aria-hidden="true"></i> Completed</span>@endif
                </div>
            </article>
        @empty
            <p class="learning-empty">{{ $search !== '' ? 'No lessons match your search.' : ($tab === 'saved' ? 'Save a lesson to find it here later.' : ($tab === 'completed' ? 'Finish a knowledge check to see your progress here.' : 'No lessons have been published yet.')) }}</p>
        @endforelse
    </div>
    {{ $lessons->links() }}
</section>
@endsection
