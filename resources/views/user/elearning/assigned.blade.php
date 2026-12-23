@extends('user.elearning.learning-layout')

@section('learning')
<a class="learning-back" href="{{ route('elearning.micro.index') }}">← My Learning</a>
<header class="learning-hero">
    <div><h1>Assigned courses</h1><p>Open the next lesson or continue through the full course at your own pace.</p></div>
</header>
<div class="learning-grid">
    @forelse($assigned as $assignment)
        <article class="learning-card">
            <h3><a href="{{ route('elearning.course', $assignment->course_id) }}">{{ $assignment->course_name }}</a></h3>
            <p>{{ $assignment->completed }} / {{ $assignment->total }} lessons completed</p>
            @if($assignment->next)
                <strong>{{ $assignment->next->name }}</strong>
                <p>{{ $assignment->due_at->isPast() ? 'Due now' : $assignment->due_at->setTimezone('Asia/Riyadh')->format('d M Y, H:i') . ' Riyadh time' }}</p>
                <div class="learning-actions">
                    <a class="learning-button learning-primary" href="{{ route('elearning.rich_text', $assignment->next->id) }}">Open next lesson</a>
                    @if($assignment->due_at->isPast())
                    <form method="post" action="{{ route('elearning.micro.snooze', $assignment->id) }}">
                        @csrf
                        <button class="learning-button" type="submit">Remind me in an hour</button>
                    </form>
                    @endif
                </div>
            @elseif($assignment->total)
                <p class="learning-complete">@include('shared.tables.workflow-status', ['workflowStatus' => 'Course completed'])</p>
            @endif
        </article>
    @empty
        <p class="learning-empty">You have no scheduled courses.</p>
    @endforelse
</div>
@endsection
