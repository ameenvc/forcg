<span class="risk-module-page">
    <a class="btn register-view-button" href="{{ $detailUrl }}" data-assessment-preview
        @if($previewItem ?? null) data-preview-item="{{ $previewItem }}" @endif
        aria-label="Quick view for {{ $previewLabel ?: 'assessment' }}" title="Quick view">
        <i class="far fa-eye" aria-hidden="true"></i>
    </a>
</span>
