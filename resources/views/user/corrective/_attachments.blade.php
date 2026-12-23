@php
    $user = Auth::user();
    $canDeleteFiles = $user && (
        Gate::allows('delete-corrective') || Gate::allows('delete-all')
        || in_array($user->email, $issue_reviewers)
        || $corrective->postedby == $user->employeeid
    );
@endphp
<div class="corrective-detail-columns">
    @foreach([['Issue files', $issuedocs, 'issue'], ['Action files', $actiondocs, 'action']] as [$title, $files, $kind])
        <div>
            <h3>{{ $title }}</h3>
            @forelse(array_filter($files, static function ($file) { return $file && strcasecmp($file, 'NULL') !== 0; }) as $file)
                @php
                    $fileExists = File::exists(public_path('storage/issue_files/'.$file));
                @endphp
                <div class="corrective-attachment-line">
                    @if($fileExists)
                        <a href="{{ asset('storage/issue_files/'.rawurlencode($file)) }}" download="{{ $file }}">
                            <i class="fa fa-download mr-1" aria-hidden="true"></i>{{ $file }}
                        </a>
                    @else
                        <span>{{ $file }} <small class="text-muted">File unavailable</small></span>
                    @endif
                    @if($canDeleteFiles && ($fileExists || $kind === 'action'))
                        <button type="button" class="btn btn-outline-danger btn-sm"
                            data-filename="{{ $file }}"
                            onclick="{{ $kind === 'issue' ? 'deleteIssueFile' : 'deleteActionFile' }}(this.dataset.filename)"
                            aria-label="Delete {{ $file }}">
                            <i class="fa fa-trash" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            @empty
                <p class="text-muted mb-0">No files attached.</p>
            @endforelse
        </div>
    @endforeach
</div>
