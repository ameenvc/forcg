@extends('layouts.backend')
@section('content')
@php
    $hse = $safetyModule === 'hseobservation';
    $title = $isResubmission ? 'Update proposed action' : 'Propose action';
    $route = $safetyModule.'.'.($isResubmission ? 'updaterespondedissue' : 'updateopenissue');
    $files = $hse
        ? ['Observation files' => $rec1->pluck('issue_file'), 'Action files' => $rec2->pluck('action_file')]
        : ['Observation files' => collect(explode(',', (string) $record->file)), 'Action files' => collect(explode(',', (string) $record->action_file))];
    $plain = function ($value) {
        return trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</p>~i', "\n", (string) $value)), ENT_QUOTES, 'UTF-8'));
    };
@endphp
<div class="content safety-workspace safety-form cgbod-form">
    @include('user.safety.header', ['safetyPage' => 'editopen', 'safetyTitle' => $title])

    <form class="safety-response-form" data-safety-workflow-form method="post" enctype="multipart/form-data" action="{{ route($route) }}">
        @csrf
        <input type="hidden" name="posted" value="{{ $record->id }}">
        <section class="safety-response-card" aria-labelledby="safety-observation-context">
            <h2 id="safety-observation-context">{{ $record->title ?: ($hse ? 'Observation details' : 'Near miss details') }}</h2>
            <dl class="safety-response-facts">
                @foreach([
                    'Record reference' => $record->issueid, 'Reported by' => $reportedBy,
                    'Category' => $hse ? ($record->categoryName ?: $record->category) : null,
                    'Department' => $department ?? $record->department,
                    'Division' => optional($record->division)->name, 'Subdivision' => optional($record->subdiv)->name,
                    'Responsible person' => $resp, 'Due date' => \App\Helpers\SafetyDisplay::date($hse ? $record->duedate : $record->targetdate),
                ] as $label => $value)
                    @if(filled($value))<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
                @endforeach
            </dl>
            <div class="safety-response-notes">
                @foreach([$hse ? 'Observation' : 'What happened', 'Recommended action'] as $index => $label)
                    <div><h3>{{ $label }}</h3><p>{{ $plain($index ? $record->agreedaction : $record->observation) ?: '—' }}</p></div>
                @endforeach
            </div>
        </section>

        <section class="safety-response-card" aria-labelledby="safety-response-heading">
            <h2 id="safety-response-heading">Your response</h2>
            @if($hse && config('risk_ai.enabled') && \App\Services\ModuleAiProvider::available('risk_ai'))
                <div class="safety-response-ai mb-3">
                    <button type="button" class="btn btn-outline-primary" data-hse-action-draft="{{ route('hseobservation.action-draft', ['id' => $record->id]) }}">
                        <i class="fa fa-magic" aria-hidden="true"></i> Suggest root cause and action
                    </button>
                    <p class="safety-response-hint mt-2">Uses the saved observation and actions to generate a draft. Review suggestions before applying them.</p>
                    <p data-hse-draft-message role="status" class="safety-response-hint"></p>
                    <div data-hse-draft-result hidden>
                        <div class="safety-response-notes"><div><h3>Potential root cause</h3><p data-hse-draft-root></p></div>
                            <div><h3>Suggested corrective action</h3><p data-hse-draft-action></p></div></div>
                        <button type="button" class="btn btn-outline-primary" data-hse-draft-apply>Use suggestions</button>
                    </div>
                </div>
                <script src="{{ asset('js/hse-action-draft.js') }}?v={{ filemtime(public_path('js/hse-action-draft.js')) }}" defer></script>
            @endif
            <div class="form-group safety-response-type">
                <label for="type">Type <span class="text-danger">*</span></label>
                <select class="form-control" id="type" name="type" required>
                    @foreach($type as $option)
                        @php($value = $hse ? $option->id : $option->name)
                        <option value="{{ $value }}" {{ trim((string) old('type', $record->type)) === (string) $value ? 'selected' : '' }}>{{ $hse ? $option->hsetype : $option->name }}</option>
                    @endforeach
                    @if(!$hse && !$type->contains('name', $record->type) && filled($record->type))
                        <option value="{{ $record->type }}" {{ old('type', $record->type) === $record->type ? 'selected' : '' }}>{{ $record->type }}</option>
                    @endif
                </select>
            </div>
            @foreach([
                'correction' => ['Immediate correction', 'Describe what was done to address the issue.'],
                'rootcause' => ['Root cause', 'Explain what led to the issue.'],
                'correctiveaction' => ['Corrective action', 'Describe what will prevent the issue from recurring.'],
            ] as $field => [$label, $help])
                <div class="form-group">
                    <label for="{{ $field }}">{{ $label }} <span class="text-danger">*</span></label>
                    <p class="safety-response-hint" id="{{ $field }}-hint">{{ $help }}</p>
                    @if($field === 'rootcause' && !empty($rootcorrectives))
                        <div class="safety-response-presets">
                            @foreach($rootcorrectives as $preset)
                                <button type="button" class="btn btn-sm btn-outline-primary" data-response-preset="{{ $preset->id }}">{{ $preset->title }}</button>
                            @endforeach
                        </div>
                        <p class="safety-response-hint" data-response-preset-status role="status" hidden></p>
                    @endif
                    <textarea class="form-control" name="{{ $field }}" id="{{ $field }}" aria-describedby="{{ $field }}-hint" rows="3" required>{{ old($field, $record->$field) }}</textarea>
                </div>
            @endforeach
        </section>

        @include('user.safety.attachment-field', ['attachmentModule' => $safetyModule, 'fileGroups' => $files,
            'uploadField' => 'action_file', 'uploadLabel' => 'Add action files (optional)'])

        @unless($isResubmission)
            <fieldset class="safety-response-card">
                <legend>Are the actions fully implemented?</legend>
                <div class="safety-response-presets">
                    @foreach(['yes' => 'Yes, fully implemented', 'no' => 'No, still in progress'] as $value => $label)
                        <label class="safety-response-choice">
                            <input type="radio" name="confirm_propose" value="{{ $value }}" {{ old('confirm_propose') === $value ? 'checked' : '' }} required>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endunless
        <div class="safety-response-footer">
            <a class="btn btn-outline-primary" href="{{ route($safetyModule.'.openissue') }}">Cancel</a>
            <button type="submit" class="btn btn-primary">{{ $isResubmission ? 'Save proposed action' : 'Submit response' }}</button>
        </div>
    </form>
</div>
@if(!empty($rootcorrectives))
<script>
    document.querySelectorAll('[data-response-preset]').forEach(button => {
        button.addEventListener('click', async () => {
            const fields = ['rootcause', 'correctiveaction'].map(id => document.getElementById(id));
            const status = document.querySelector('[data-response-preset-status]');
            if (fields.some(field => field.value.trim()) && !window.confirm('Replace the current root cause and corrective action with this preset?')) return;
            button.disabled = true;
            status.hidden = false;
            status.textContent = 'Loading preset…';
            try {
                const response = await fetch(@json(route($hse ? 'hse.displayrootcorrectiveajax' : 'nearmiss.displayrootcorrectiveajax')), {
                    method: 'POST',
                    headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
                    body: JSON.stringify({data_id: button.dataset.responsePreset})
                });
                if (!response.ok) throw new Error();
                const preset = await response.json();
                fields[0].value = preset.rootdata ?? '';
                fields[1].value = preset.correctdata ?? '';
                status.textContent = 'Preset applied.';
            } catch {
                status.textContent = 'The preset could not be loaded. You can still enter the response manually.';
            } finally {
                button.disabled = false;
            }
        });
    });
</script>
@endif
@endsection
