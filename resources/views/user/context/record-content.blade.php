<div class="context-record-groups">
    @if($kind === 'parties' && !empty($isPreview) && empty($showOverview))
        @include('user.context.party-requirements')
    @endif
    @foreach($report['groups'] as $group => $fields)
        @continue(isset($report['requirementAnchors'][$group]))
        <section class="rd-card" @isset($report['requirementAnchors'][$group]) id="{{ $report['requirementAnchors'][$group] }}" @endisset>
            <div class="rd-section-heading"><h2>{{ $group }}</h2></div>
            <dl class="context-facts">
                @foreach($fields as $label => $value)
                    <div @if(strlen((string) $value) > 90 || in_array($label, ['Scope', 'Issue', 'Purpose', 'Requirement', 'Reason', 'Benefits', 'Impacts', 'Risk identified'], true)) class="context-fact-wide" @endif>
                        <dt>{{ $label }}</dt>
                        <dd>
                            @if($label === 'Status')
                                @include('user.context.status', ['status' => $value])
                            @elseif($label === 'Supporting attachment' && $value)
                                <span>{{ $value }}</span>
                                @include('user.context.attachment-links', ['attachmentId' => $recordId, 'attachmentName' => $value])
                            @elseif(isset($report['links'][$label]))
                                <a href="{{ $report['links'][$label] }}">{{ $value }}</a>
                            @else
                                {{ $value === null || trim((string) $value) === '' ? '—' : $value }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endforeach
    @if($kind === 'parties' && empty($showOverview) && empty($isPreview))
        @include('user.context.party-requirements')
    @endif
</div>
