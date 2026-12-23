@extends('layouts.backend')

@section('content')
<div class="content cgbod-form risk-register risk-module-page audit-workspace">
    @include('user.audit.readiness.header', ['readinessTitle' => 'Audit Readiness', 'readinessBack' => route('user.modules'), 'readinessBackLabel' => 'Back to all modules'])
    <section class="audit-panel p-4 mb-3">
        <h2 class="h5">Start an assessment</h2>
        @include('user.audit.shared.errors')
        <form method="post" action="{{ route('audit.readiness.store') }}">
            @csrf
            <div class="form-group">
                <label for="readiness-title">Assessment name</label>
                <input id="readiness-title" class="form-control" name="title" value="{{ old('title') }}" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="readiness-scope">Scope</label>
                <textarea id="readiness-scope" class="form-control" name="scope" rows="2" maxlength="2000" placeholder="Sites, departments or processes covered">{{ old('scope') }}</textarea>
            </div>
            <fieldset class="form-group">
                <legend class="h6">Standards</legend>
                <p class="text-muted">Select up to 10 applicable standards. The first 10 are selected by default.</p>
                @forelse($standards as $standard)
                    <div class="form-check mb-2">
                        <input id="readiness-standard-{{ $standard->id }}" class="form-check-input" type="checkbox" name="standards[]" value="{{ $standard->id }}" @if(in_array($standard->id, (array) old('standards', $defaultStandards))) checked @endif>
                        <label class="form-check-label" for="readiness-standard-{{ $standard->id }}">{{ $standard->name }}</label>
                    </div>
                @empty
                    <p class="text-muted">Add an applicable standard to the Standards Register to begin.</p>
                @endforelse
            </fieldset>
            <button type="submit" class="btn btn-primary risk-header-button" @if($standards->isEmpty()) disabled @endif>Create assessment</button>
        </form>
    </section>
    <section class="audit-panel p-4">
        <h2 class="h5">Saved assessments</h2>
        <ul class="list-group list-group-flush mb-3">
            @forelse($assessments as $assessment)
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <a href="{{ route('audit.readiness.show', $assessment->id) }}">{{ $assessment->title }}</a>
                    <span class="text-muted">{{ \App\Helpers\SafetyDisplay::date($assessment->updated_at) }}</span>
                </li>
            @empty
                <li class="list-group-item px-0 text-muted">No assessments saved.</li>
            @endforelse
        </ul>
        {{ $assessments->links('shared.tables.pagination') }}
    </section>
</div>
@endsection
