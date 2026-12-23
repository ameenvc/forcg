@extends('layouts.backend')

@section('content')
<link rel="stylesheet" href="{{ asset('css/audit-readiness.css') }}?v={{ filemtime(public_path('css/audit-readiness.css')) }}">
<div class="content cgbod-form risk-register risk-module-page audit-workspace">
    @include('user.audit.readiness.header', [
        'readinessTitle' => $assessment->title, 'readinessScope' => $assessment->scope,
        'readinessBack' => route('audit.readiness.index'), 'readinessBackLabel' => 'Back to assessments',
        'readinessForm' => 'audit-readiness-assessment',
    ])
    @if(session('readiness_saved'))<p class="alert alert-success" role="status">Assessment saved.</p>@endif
    @include('user.audit.shared.errors')
    @include('user.audit.readiness.status-summary')
    <p class="audit-help">Automated ratings show evidence coverage in cgbod. Review the source before setting the assessor rating. You can save ratings and add notes later. Module register counts are organization-wide. Confirm that the source records apply to your assessment scope.</p>
    <p class="audit-help" data-readiness-refresh-feedback>System evidence status refreshes every 30 seconds while this page is open.</p>
    <form id="audit-readiness-assessment" data-packed-checks="{{ !empty($packedChecks) ? '1' : '0' }}" method="post" action="{{ route('audit.readiness.update', $assessment->id) }}"
          data-readiness-status-url="{{ route('audit.readiness.system-status', $assessment->id) }}">

        @csrf
        <input type="hidden" name="revision" value="{{ old('revision', $assessment->revision) }}">
        @if($checks->count() > 1)
            <div class="readiness-standard-tabs mb-3" role="tablist" aria-label="Assessment standards" data-readiness-tablist hidden>
                @foreach($checks as $standardId => $standardChecks)
                    <button type="button" class="readiness-rating" role="tab" id="readiness-tab-{{ $standardId }}" aria-controls="readiness-standard-{{ $standardId }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">
                        <span>{{ $standardChecks->first()['standard'] }}</span>
                        <small data-readiness-tab-progress></small>
                    </button>
                @endforeach
            </div>
        @endif
        @foreach($checks as $standardId => $standardChecks)
            @php
                $name = $standardChecks->first()['standard'];
                $counts = $standardChecks->countBy('status');
            @endphp
            <section class="audit-panel p-4 mb-3" id="readiness-standard-{{ $standardId }}" data-readiness-standard>
                <h2 class="h5" id="readiness-standard-title-{{ $standardId }}">{{ $name }}</h2>
                <div class="d-flex flex-wrap mb-3" aria-label="Saved check counts">
                    @foreach($statuses as $key => $label)
                        <span class="badge readiness-rating mr-2 mb-1" data-rating="{{ $key }}">{{ $label }} {{ $counts->get($key, 0) }}</span>
                    @endforeach
                </div>
                @if($canSeeAuditEvidence)
                <details class="mb-3">
                    <summary>cgbod audit evidence ({{ count($evidence[$name] ?? []) }})</summary>
                    <p class="text-muted mt-2">Up to five matching schedules from the 500 most recently added active audit schedules. Confirm that the date and scope apply to this assessment.</p>
                    <ul>
                        @forelse($evidence[$name] ?? [] as $audit)
                            <li><a href="{{ route('audit.record', $audit->id) }}">{{ $audit->aud_id ?: $audit->id }}</a> · {{ \App\Helpers\SafetyDisplay::date($audit->date) }} · {{ $audit->status }}</li>
                        @empty
                            <li>No matching schedules found in this sample. Add a manual evidence reference where available.</li>
                        @endforelse
                    </ul>
                </details>
                @else
                    <p class="text-muted">You can add evidence references below. Linked audit schedules are available to users with Audit Management access.</p>
                @endif
                <p class="small text-muted">Use these evidence prompts alongside the applicable published edition and any sector, certification or national requirements.</p>
                            <div class="table-responsive">
                    <table class="table table-vcenter risk-module-table audit-register-table">
                        <thead><tr><th scope="col">Readiness check</th><th scope="col">Automated assessment</th><th scope="col">Assessor rating</th><th scope="col">Evidence or follow-up notes (optional)</th></tr></thead>
                        <tbody>
                            @foreach($standardChecks as $index => $check)
                                <tr>
                                    <th scope="row">{{ $check['label'] }} @if($check['clause']) <small class="d-block text-muted">Clause {{ $check['clause'] }}</small> @endif</th>
                                    <td>
                                        <span class="badge readiness-rating text-wrap text-left" data-rating="{{ $systemStatuses[$index]['rating'] }}" data-readiness-system-status="{{ $index }}">{{ $systemStatuses[$index]['label'] }}</span>
                                        <small class="d-block mt-1" data-readiness-system-reason="{{ $index }}">{{ $systemStatuses[$index]['reason'] }}</small>
                                        @if(isset($sourceLinks[$check['clause']]))
                                            <a class="d-block mt-1" href="{{ $sourceLinks[$check['clause']]['url'] }}">{{ $sourceLinks[$check['clause']]['label'] }}</a>
                                        @endif
                                        @foreach($check['evidence_modules'] ?? [] as $module)
                                            @if($availableModules->has($module))
                                                <a class="d-block mt-1" href="{{ $availableModules[$module]['url'] }}">{{ $availableModules[$module]['name'] }}</a>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td>
                                        <select class="form-control readiness-rating" data-rating="{{ old('checks.'.$index.'.status', $check['status']) }}" name="checks[{{ $index }}][status]" aria-label="{{ $name }} {{ $check['label'] }} status">
                                            @foreach($statuses as $key => $label)
                                                <option value="{{ $key }}" @if(old('checks.'.$index.'.status', $check['status']) === $key) selected @endif>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" class="btn btn-sm audit-secondary mt-1 readiness-use-suggestion" data-readiness-use-suggestion hidden>
                                            Use suggested rating
                                        </button>
                                    </td>
                                    <td>
                                        <textarea class="form-control" rows="2" maxlength="2000" name="checks[{{ $index }}][notes]" aria-label="{{ $name }} {{ $check['label'] }} evidence" placeholder="Record IDs, document references or action needed">{{ old('checks.'.$index.'.notes', $check['notes']) }}</textarea>
                                        @error('checks.'.$index.'.notes')<span class="text-danger">{{ $message }}</span>@enderror
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
        <div class="d-flex justify-content-end mb-4">
            <a class="btn btn-outline-primary risk-header-button mr-2" href="{{ route('audit.readiness.index') }}">Back to assessments</a>
            <button class="btn btn-primary risk-header-button" type="submit"><i class="fa fa-check mr-1" aria-hidden="true"></i>Save assessment</button>
        </div>
    </form>
    @if($moduleSuggestions)
        <section class="audit-panel readiness-module-suggestions p-4 mb-3" aria-labelledby="readiness-module-suggestions">
            <h2 id="readiness-module-suggestions" class="h5">cgbod modules that can help close gaps</h2>
            <ul class="mb-0">
                @foreach($moduleSuggestions as $key => $label)
                    <li>
                        @if($availableModules->has($key))
                            <a href="{{ $availableModules[$key]['url'] }}">{{ $label }}</a>
                        @else
                            {{ $label }} <span class="text-muted">· Ask your administrator about access</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
<script defer src="{{ asset('js/audit-readiness-status.js') }}?v={{ filemtime(public_path('js/audit-readiness-status.js')) }}"></script>
@endsection
