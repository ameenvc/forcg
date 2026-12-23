@php
 $licenceFiles=array_values(array_filter(array_map('trim',explode(',',(string)$licence->file)),function($file){return $file!==''&&$file!=='NULL';}));
@endphp
<div class="compliance-file-list">
@forelse($licenceFiles as $file)
<div class="compliance-file-card"><span class="compliance-file-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'file'])</span><span class="compliance-file-name">{{ $file }}</span><a class="btn compliance-secondary" href="{{ asset('storage/compliance_files/'.rawurlencode($file)) }}" target="_blank" rel="noopener">Open</a><a class="btn compliance-secondary" href="{{ asset('storage/compliance_files/'.rawurlencode($file)) }}" download="{{ $file }}">Download</a>@if($removable??false)<button type="button" class="btn compliance-secondary remove-attachment" data-filename="{{ $file }}" aria-label="Remove {{ $file }}">Remove</button>@endif</div>
@empty<p class="compliance-file-empty">No attachments recorded.</p>@endforelse
</div>
