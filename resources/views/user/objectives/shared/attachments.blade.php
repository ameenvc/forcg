<div id="{{ $attachmentModalId }}" class="modal fade risk-quick-view objective-attachment-modal" tabindex="-1" role="dialog" aria-labelledby="{{ $attachmentModalId }}-title" aria-hidden="true">
 <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
  <div class="modal-header"><div><span class="risk-detail-eyebrow">{{ $attachmentRecord->objective_id }}</span><h2 class="modal-title" id="{{ $attachmentModalId }}-title">Objective attachments</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
  <div class="modal-body rq-body"><div class="table-responsive"><table class="table objective-attachment-table"><thead><tr><th>Attachment</th><th>Actions</th></tr></thead><tbody>
   @forelse(collect(explode(',',(string)$attachmentRecord->files))->map('trim')->filter()->filter(function($file){return basename($file)===$file && $file!=='.' && $file!=='..';}) as $file)
   <tr><td>{{ preg_replace('/_\d+_[^.]+(\.[^.]+)$/', '$1', $file) }}</td><td><a class="btn objective-secondary" href="{{ asset('storage/objectives_files/' . rawurlencode($file)) }}" download="{{ $file }}"><i class="fa fa-download mr-1" aria-hidden="true"></i>Download</a>@if($allowAttachmentRemoval ?? false)<button type="button" class="btn btn-outline-danger remove-attachment" data-filename="{{ $file }}">Remove</button>@endif</td></tr>
   @empty<tr><td colspan="2">No attachments recorded.</td></tr>@endforelse
  </tbody></table></div></div>
  <div class="modal-footer rq-footer"><button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button></div>
 </div></div>
</div>
