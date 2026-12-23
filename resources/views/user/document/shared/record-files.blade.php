@php
    $recordFiles = app(\App\Services\DocumentLibrary::class)->files($id);
    $canManageFiles = app(\App\Services\DocumentWorkspace::class)->canEdit(Auth::user());
@endphp
<section id="record-files" class="block document-detail-section">
    <div class="document-library-heading">
        <h2>Document files <small>{{ count($recordFiles) }}</small></h2>
        @if($canManageFiles)
            <a class="btn document-secondary" href="{{ route('doc.files', ['files' => $id, 'return_to_record' => 1]) }}">Manage files</a>
        @endif
    </div>
    <div class="document-library-file-list">
        @forelse($recordFiles as $recordFile)
            <div class="document-library-file">
                <div>
                    <strong>{{ $recordFile['name'] }}</strong>
                    <small>{{ $recordFile['path'] }}{{ $recordFile['available'] ? '' : ' · File is no longer available' }}</small>
                </div>
                <div class="document-library-file-actions">
                    @if($recordFile['available'])
                        @if($recordFile['preview'] || $recordFile['view'])
                            <a class="btn document-secondary" href="{{ $recordFile['preview'] ?? $recordFile['view'].(strpos($recordFile['view'], '?') === false ? '?' : '&').'display=1' }}" target="_blank" rel="noopener">Preview</a>
                        @endif
                        <a class="btn document-secondary" href="{{ $recordFile['download'] }}">Download</a>
                    @endif
                    @if($canManageFiles && $recordFile['unlink'])
                        <form method="post" action="{{ $recordFile['unlink'] }}" onsubmit="return confirm('Remove this link? The file will stay in the library.')">
                            @csrf
                            @method('DELETE')
                            <button class="btn document-secondary" type="submit" aria-label="Remove link to {{ $recordFile['name'] }}">Remove link</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p>No files linked to this document yet.</p>
        @endforelse
    </div>
</section>
