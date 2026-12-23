<dialog class="safety-upload-dialog cgbod-form" data-safety-attachment-dialog aria-labelledby="safety-upload-title">
    <form method="post" enctype="multipart/form-data" data-safety-attachment-form>
        @csrf
        <header class="safety-upload-heading">
            <div>
                <h2 id="safety-upload-title">Add attachments</h2>
                <span data-safety-attachment-reference></span>
            </div>
            <button type="button" class="btn btn-alt-secondary safety-upload-close" data-safety-attachment-close aria-label="Close attachment dialog">&times;</button>
        </header>
        <div class="safety-upload-fields">
            <div class="safety-upload-field">
                <label for="safety-action-files">Action evidence</label>
                <input class="form-control" type="file" id="safety-action-files" name="fileToUpload[]" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp,.avif,.pdf,.doc,.docx,.xlsx,.xls,.csv" multiple>
            </div>
            <div class="safety-upload-field">
                <label for="safety-issue-files">Report evidence</label>
                <input class="form-control" type="file" id="safety-issue-files" name="fileToUpload1[]" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp,.avif,.pdf,.doc,.docx,.xlsx,.xls,.csv" multiple>
            </div>
            <p class="safety-upload-status" data-safety-attachment-status role="status" aria-live="polite" hidden></p>
        </div>
        <footer class="safety-upload-actions cgbod-form-actions">
            <button type="button" class="btn btn-alt-secondary" data-safety-attachment-close data-safety-attachment-cancel>Cancel</button>
            <button type="submit" class="btn btn-primary" disabled><i class="fa fa-upload" aria-hidden="true"></i> Upload files</button>
        </footer>
    </form>
</dialog>
