@extends('layouts.backend')
@section('content')
<div class="content safety-workspace safety-form cgbod-form">
    @include('user.safety.header', ['safetyModule' => 'hseobservation', 'safetyPage' => 'closurereview', 'safetyTitle' => 'Closure review'])
    <div class="safety-response-form">
        @include('user.hseobservation._review-context')
        <section class="safety-response-card">
            <h2>Completed response</h2>
            <div class="safety-response-notes safety-description-stack">
                @foreach(['Immediate correction' => $data->correction, 'Root cause' => $data->rootcause, 'Corrective action' => $data->correctiveaction] as $label => $value)
                    <div><h3>{{ $label }}</h3><p>{{ trim(strip_tags($value ?? '')) ?: '—' }}</p></div>
                @endforeach
            </div>
        </section>
        @include('user.safety.attachment-field', ['attachmentModule' => 'hseobservation',
            'fileGroups' => ['Observation files' => $rec1->pluck('issue_file'), 'Action files' => $rec2->pluck('action_file')]])
        <form method="post" action="{{ route('hseobservation.close-record', ['id' => $data->id]) }}" class="safety-response-footer">
            @csrf
            <a class="btn btn-outline-primary" href="{{ route('hseobservation.changes', ['val' => $data->id]) }}" data-task-dialog>Need more action</a>
            <button class="btn btn-primary" type="submit" onclick="return confirm('Close this observation?')">Close observation</button>
        </form>
    </div>
</div>
@endsection
