@extends('user.elearning.learning-layout')

@section('learning')
<a class="learning-back" href="{{ route('elearning.course', $course->id) }}">← {{ $course->name }}</a>
<header class="learning-hero">
    <div><h1>Schedule lesson delivery</h1><p>{{ $course->name }}</p></div>
</header>
@if(session('micro_notice'))<p class="learning-feedback" role="status">{{ session('micro_notice') }}</p>@endif
@if($errors->any())<p class="learning-feedback" role="alert">{{ $errors->first() }}</p>@endif
@if($course->published)
<form method="post" action="{{ route('elearning.delivery.assign', $course->id) }}" class="learning-panel learning-form">
    @csrf
    <label>Users
        <select data-people-select name="users[]" multiple size="6">
            @foreach($users as $user)
                <option value="{{ $user->id }}">{{ $user->name }} · {{ $user->email }}</option>
            @endforeach
        </select>
    </label>
    <label>Include a department
        <select name="department">
            <option value="">Choose a department</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}">{{ $department->departmentname }}</option>
            @endforeach
        </select>
    </label>
    <label>First lesson due (Riyadh time)
        <input type="datetime-local" name="starts" value="{{ old('starts', now()->timezone('Asia/Riyadh')->format('Y-m-d\TH:i')) }}" required>
    </label>
    <label>Hours between lessons
        <input type="number" name="interval" min="1" max="168" value="{{ old('interval', 24) }}" required>
    </label>
    <p>Enter 24 for daily delivery or 168 for weekly delivery.</p>
    <button class="learning-button learning-primary" type="submit">Assign course</button>
</form>
@else
    <p class="learning-feedback">Publish this course before assigning scheduled lessons.</p>
@endif
<section class="learning-panel mt-3 table-responsive">
    <h2>Assignments</h2>
    <table class="learning-table">
        <thead><tr><th>Learner</th><th>First lesson (Riyadh time)</th><th>Interval</th><th>Completion</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($assignments as $assignment)
            <tr>
                <th scope="row">{{ $assignment->name }}</th>
                <td>{{ \Carbon\CarbonImmutable::parse($assignment->starts_at, 'UTC')->setTimezone('Asia/Riyadh')->format('d M Y, H:i') }}</td>
                <td>{{ $assignment->interval_hours }} hours</td>
                <td>{{ $completionCounts->get($assignment->user_id, 0) }} / {{ $topicCount }}</td>
                <td>
                    <form method="post" action="{{ route('elearning.delivery.remove', [$course->id, $assignment->id]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="learning-button" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No assignments yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $assignments->links() }}
</section>
@endsection
