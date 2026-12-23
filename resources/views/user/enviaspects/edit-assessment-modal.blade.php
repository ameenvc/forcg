<div class="modal fade assessment-edit-modal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="assessment-edit-title">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" action="{{ url('user/enviaspects/editnew') }}" method="post">
            @csrf
            <input type="hidden" name="id" value="{{ $record->Eid }}">
            <div class="modal-header">
                <h2 class="modal-title h5" id="assessment-edit-title">Edit assessment</h2>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" role="alert" hidden></div>
                <div class="form-group">
                    <label for="assessment-edit-activity">Environmental activity</label>
                    <input class="form-control" id="assessment-edit-activity" name="activity" value="{{ $record->activity }}" maxlength="255" required>
                </div>
                <div class="form-group mb-0">
                    <label for="assessment-edit-location">Location</label>
                    <input class="form-control" id="assessment-edit-location" name="location" value="{{ $record->location }}" maxlength="255" required>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-primary" type="button" data-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</div>
