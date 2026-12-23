<section class="safety-response-card safety-attachment-field">
    <h2>Supporting files</h2>
    @if(!empty($fileGroups))
        <div class="safety-response-notes">
            @foreach($fileGroups as $label => $files)
                <div>
                    <h3>{{ $label }}</h3>
                    @forelse(collect($files)->map(function ($file) { return trim((string) $file); })->filter(function ($file) { return $file !== '' && strcasecmp($file, 'null') !== 0 && basename($file) === $file && strpos($file, chr(92)) === false; })->unique() as $file)
                        @php
                            $folder = is_file(public_path('storage/nearmiss/'.$file)) ? 'nearmiss' : 'issue_files';
                            $url = $attachmentModule === 'hseobservation' ? route('hseobservation.attachment.download', ['name' => $file]) : asset('storage/'.$folder.'/'.rawurlencode($file));
                        @endphp
                        <a class="safety-response-file" href="{{ $url }}" download="{{ $file }}"><i class="fa fa-download" aria-hidden="true"></i> {{ $file }}</a>
                    @empty
                        <p>No files attached.</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    @endif
    @if(!empty($uploadField))
        <div class="form-group mb-0 mt-2">
            <label for="{{ $uploadField }}">{{ $uploadLabel ?? 'Add supporting files' }}</label>
            <input type="file" class="form-control" id="{{ $uploadField }}" name="{{ $uploadField }}[]" multiple
                accept=".jpg,.jpeg,.png,.gif,.webp,.bmp,.avif,.pdf,.doc,.docx,.xls,.xlsx,.csv" aria-describedby="{{ $uploadField }}-attachment-help">
            <small class="form-text text-muted" id="{{ $uploadField }}-attachment-help">Images, PDF, Word, Excel, or CSV. You can select more than one file.</small>
        </div>
    @endif
</section>
