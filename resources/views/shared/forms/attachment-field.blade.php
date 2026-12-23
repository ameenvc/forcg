@include('shared.forms.field-feedback')
<label for="{{ $attachmentId }}">{{ $attachmentLabel ?? 'Attachments' }}</label>
<input type="file" class="form-control" id="{{ $attachmentId }}" name="{{ $attachmentName }}[]" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" multiple aria-describedby="{{ $attachmentId }}-help {{ $attachmentId }}-files" data-attachment-list="{{ $attachmentId }}-files">
<small class="form-text text-muted" id="{{ $attachmentId }}-help">Up to five files, 5 MB each. Accepted formats are PDF, JPG, PNG, Word and Excel.</small>
<div class="small" aria-live="polite" data-file-names id="{{ $attachmentId }}-files"></div>
