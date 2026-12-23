<span class="context-attachment-actions">
    @if(preg_match('/\.(pdf|png|jpe?g|gif)$/i', $attachmentName))
        <a href="{{ route('change-log.attachment', ['id' => $attachmentId, 'preview' => 1]) }}" target="_blank" rel="noopener">Preview</a>
    @endif
    <a href="{{ route('change-log.attachment', $attachmentId) }}">Download</a>
</span>
