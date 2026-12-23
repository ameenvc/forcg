@extends('layouts.backend')
@section('content')
<div class="content safety-workspace safety-form cgbod-form">
    @include('user.safety.header', ['safetyModule' => 'hseobservation', 'safetyPage' => 'statusreview', 'safetyTitle' => 'Review action'])
    <form class="safety-response-form" data-safety-workflow-form method="post" enctype="multipart/form-data" action="{{ route('hseobservation.approved') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $data->id }}">
        @include('user.hseobservation._review-context')
        <section class="safety-response-card">
            <h2>Proposed response</h2>
            @foreach(['correction' => 'Immediate correction', 'rootcause' => 'Root cause', 'correctiveaction' => 'Corrective action'] as $field => $label)
                <div class="form-group">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="3" required>{{ old($field, $data->$field) }}</textarea>
                </div>
            @endforeach
        </section>
        @include('user.safety.attachment-field', ['attachmentModule' => 'hseobservation',
            'fileGroups' => ['Observation files' => $rec1->pluck('issue_file'), 'Action files' => $rec2->pluck('action_file')],
            'uploadField' => 'review_files', 'uploadLabel' => 'Add review evidence (optional)'])
        <div class="safety-response-footer">
            <a class="btn btn-outline-primary" href="{{ route('hseobservation.notok_remarks', ['val' => $data->id]) }}">Reject action</a>
            <button class="btn btn-primary" type="submit">Approve action</button>
        </div>
    </form>
</div>
@endsection
