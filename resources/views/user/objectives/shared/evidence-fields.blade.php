<div class="form-group col-12">
    <fieldset class="col-sm-12">
        <legend class="col-form-label">Evidence</legend>
        <div class="objective-evidence-fields">
            <div>
                <button type="button" class="btn objective-secondary" data-toggle="modal" data-target="#{{ $attachmentModalId }}">View attachments</button>
                @unless($allowAttachmentRemoval)
                    @include('user.objectives.shared.attachments', ['attachmentRecord' => $record, 'allowAttachmentRemoval' => false])
                @endunless
            </div>
            <div>
                @include('shared.forms.attachment-field', ['attachmentId' => 'document', 'attachmentName' => 'document', 'attachmentLabel' => 'New evidence attachments'])
            </div>
        </div>
    </fieldset>
</div>
