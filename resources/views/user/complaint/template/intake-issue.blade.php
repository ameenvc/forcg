<div class="row">
    <div class="form-group col-sm-12">
        <label class="col-sm-12 col-form-label" for="title" style="font-size: 13px;">Complaint Title <span class="text-danger">*</span></label>
        <div class="col-sm-12">
            <input type="text" class="form-control" style="font-size: 13px;" id="title" name="title" placeholder="Summarize the issue in a few words" value="{{old('title')}}" required>
        </div>
    </div>
    <div class="form-group col-sm-12 col-md-12">
        <label class="col-sm-12 col-form-label" for="complaint" style="font-size: 13px;">Complaint Description <span class="text-danger">*</span></label>
        <div class="col-sm-12">
            <textarea type="text" class="form-control" style="font-size: 13px;" id="complaint" aria-describedby="record-help-complaint" name="complaint" data-record-review-required placeholder="Describe the issue and its effect on the customer">{{old('complaint')}}</textarea>
            <small class="record-intake-hint" id="record-help-complaint">Record what happened, when it occurred, and how it affected the customer.</small>
            <div id="complaint-error" class="text-danger" style="display:none;font-size:12px;">Complaint Description field is required.</div>
        </div>
    </div>
</div>
