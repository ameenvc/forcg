@extends('user.elearning.learning-layout')

@section('learning')
<a class="learning-back" href="{{ route('elearning.micro.index') }}">← My Learning</a>
<header class="learning-hero">
    <div>
        <h1>Manage lessons</h1>
        <p>Publish short lessons and review how learners use them.</p>
    </div>
    <a class="learning-button learning-primary" href="{{ route('elearning.micro.edit') }}">Create lesson</a>
</header>
@if(session('micro_notice'))<p class="learning-feedback" role="status">{{ session('micro_notice') }}</p>@endif
<div class="learning-panel table-responsive">
    <table class="learning-table">
        <thead><tr><th scope="col">Lesson</th><th scope="col">Status</th><th scope="col">Completions</th><th scope="col">Attempts</th><th scope="col">Actions</th></tr></thead>
        <tbody>
            @forelse($lessons as $lesson)
                <tr>
                    <th scope="row">{{ $lesson->title }} <small>{{ $lesson->topic }}</small></th>
                    <td>{{ $lesson->published_at ? 'Published' : 'Draft' }}</td>
                    <td>{{ $lesson->completions }}</td>
                    <td>{{ $lesson->attempts }}</td>
                    <td>
                        <div class="learning-actions">
                            <a href="{{ route('elearning.micro.edit', $lesson->id) }}">Edit</a>
                            <form method="post" action="{{ route('elearning.micro.publish', $lesson->id) }}">
                                @csrf
                                <input type="hidden" name="published" value="{{ $lesson->published_at ? 0 : 1 }}">
                                <button type="submit" class="learning-button">{{ $lesson->published_at ? 'Unpublish' : 'Publish' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No lessons yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $lessons->links() }}
@endsection
