@php($isReference = $referenceTrigger ?? false)
<button type="button" class="{{ $isReference ? 'module-record-reference' : 'btn register-view-button module-row-icon safety-view-button' }}"
    data-safety-view="safety-view-{{ $issue->id }}" @isset($detailUrl) data-safety-detail-url="{{ $detailUrl }}" @endisset
    aria-label="View {{ $issue->register_reference }}" aria-haspopup="dialog" title="View {{ $issue->register_reference }}">
    @if($isReference)
        {{ $issue->register_reference }}
    @else
        <i class="far fa-eye" aria-hidden="true"></i>
    @endif
</button>
