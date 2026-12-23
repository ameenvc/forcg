@extends('layouts.multiselect')

@section('content')
@include('user.context.assets')
@php
    $singleItem = isset($items) && count($items) === 1 ? reset($items) : null;
    $exampleFields = collect($singleItem['sections'] ?? $sections)->collapse()->merge($repeater ?? []);
    $contextFormExample = (!isset($items) || $singleItem)
        && $exampleFields->only(['title', 'intr_party', 'reqip'])->isNotEmpty()
        ? array_intersect_key(config('context_form_examples.'.$kind, []), $exampleFields->all())
        : [];
    if ($contextFormExample && $exampleFields->has('next_review_on')) {
        $contextFormExample['next_review_on'] = today('Asia/Riyadh')->addDays(30)->toDateString();
    }
    $backUrl = isset($recordId) ? \App\Services\ContextRegister::recordUrl($kind, $recordId) : route(\App\Services\ContextRegister::PAGES[$kind][1]);
@endphp
@if($contextFormExample)
    <script defer src="{{ versionedCache('js/context-form-examples.js') }}"></script>
@endif
<div class="content risk-workspace cgbod-form risk-form-page risk-form-shell risk-module-page context-workspace">
    @include('user.context.form-header')
    <div class="block block-rounded rf-form-card cgbod-form-card">
        <div class="block-content block-content-full">
            @include('user.context.notices')
            @if(!empty($showOverview))
                <details class="rd-card mb-3">
                    <summary>Current change request details</summary>
                    @include('user.context.record-content')
                </details>
            @endif
            @if(!empty($reviewSubject))
                <div class="rd-card mb-3"><strong>Requirement under review</strong><p class="mb-0">{{ $reviewSubject }}</p></div>
            @endif
            @if(!empty($suggestion))
                <div class="alert alert-info">
                    <p class="mb-2">{{ $suggestion }}</p>
                    @if(isset($report['links']['Corrective action']))
                        <a class="btn btn-sm btn-outline-primary" href="{{ $report['links']['Corrective action'] }}">Open source record</a>
                    @endif
                    <button type="button" class="btn btn-sm btn-outline-primary" data-context-suggestion="{{ $suggestion }}">Use as reason</button>
                </div>
            @endif
            @if(isset($hidden['context_id']))
                <dl class="context-facts mb-3">
                    <div><dt>Department</dt><dd>{{ $record->departmentDetails->departmentname ?? ($record->department ?: '—') }}</dd></div>
                </dl>
            @endif
            <form class="risk-module-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" data-context-upload>
                @csrf
                @if($contextFormExample)
                    <script type="application/json" data-context-form-example>@json($contextFormExample, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
                    <div class="alert alert-info" role="status" data-context-example-status hidden></div>
                @endif
                @foreach($hidden ?? [] as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $key === '_record_version' ? old($key, $value) : $value }}">
                @endforeach
                <p class="context-secondary"><span class="text-danger" aria-hidden="true">*</span> Required fields</p>
                <div class="alert alert-danger" role="alert" data-context-upload-errors hidden tabindex="-1"></div>
                <div class="context-upload-status" data-context-upload-status hidden>
                    <label for="context-upload-progress">Attachment upload</label>
                    <progress id="context-upload-progress" max="100"></progress>
                    <span data-context-upload-label role="status"></span>
                </div>
                @if(isset($items))
                    @foreach($items as $id => $item)
                        <input type="hidden" name="_record_versions[{{ $id }}]" value="{{ old('_record_versions.'.$id, $item['version']) }}">
                        @if(count($items) > 1)<h2 class="h5">{{ $item['title'] }}</h2>@endif
                        @include('user.context.form-sections', [
                            'sections' => $item['sections'], 'values' => $item['values'], 'attachment' => $item['attachment'] ?? null,
                            'attachmentRecordId' => $id, 'inputPrefix' => 'records['.$id.']',
                            'errorPrefix' => 'records.'.$id.'.', 'sectionPrefix' => 'context-'.$id,
                        ])
                    @endforeach
                @else
                    @include('user.context.form-sections', ['inputPrefix' => '', 'errorPrefix' => '', 'values' => $values ?? []])
                @endif
                @if(isset($repeater))
                    @php
                        $rows = old('doc', [[]]);
                        $rows = is_array($rows) ? $rows : [[]];
                    @endphp
                    <section class="risk-form-section cgbod-form-section" aria-labelledby="context-repeater-heading">
                        <div class="rf-section-heading"><h2 id="context-repeater-heading">{{ $repeaterTitle }}</h2></div>
                        @if(!empty($ratingGuides))
                            <details class="mb-3">
                                <summary>Environmental rating guides</summary>
                                <div class="context-rating-guides">
                                    @foreach(['A', 'B', 'C', 'D', 'E', 'F', 'Significance'] as $guide)
                                        @if(is_file(public_path('storage/envinfo/'.$guide.'.PNG')))
                                            <a href="{{ asset('storage/envinfo/'.$guide.'.PNG') }}" target="_blank" rel="noopener">{{ $guide === 'Significance' ? 'Significance guide' : 'Factor '.$guide }}</a>
                                        @endif
                                    @endforeach
                                    <span class="context-secondary">Significance is calculated from factors A through E.</span>
                                </div>
                            </details>
                        @endif
                        <div data-context-rows>
                            @foreach($rows as $index => $row)
                                @include('user.context.form-row', ['row' => is_array($row) ? $row : []])
                            @endforeach
                        </div>
                        <template data-context-row-template>
                            @include('user.context.form-row', ['index' => '__INDEX__', 'row' => []])
                        </template>
                        <button class="btn btn-outline-primary" type="button" data-context-add-row>
                            @include('user.audit.shared.icon', ['auditIcon' => 'plus']) Add {{ strtolower($repeaterLabel) }}
                        </button>
                    </section>
                @endif
                <div class="context-form-footer">
                    <a class="btn btn-secondary" href="{{ $backUrl }}">Cancel</a>
                    <button class="btn btn-primary" type="submit">{{ $submit ?? (isset($items) ? 'Save changes' : 'Submit') }}</button>
                </div>
            </form>
            @foreach($items ?? [] as $id => $item)
                @if(!empty($item['attachment']))
                    <form id="context-remove-attachment-{{ $id }}" action="{{ route('change-log.attachment.remove', $id) }}" method="POST" data-context-confirm="Remove this attachment?">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            @endforeach
        </div>
    </div>
</div>
@endsection
