@include('shared.forms.risk-assets')
<!-- Not fully implemented Modal -->
<div class="risk-module-form modal not-fully-implemented-popup"
     id="not-fully-implemented-{{ $mitigation->id }}" tabindex="-1" role="dialog"
     aria-labelledby="mitigation-not_fully_implemented_form-title-{{ $mitigation->id }}" aria-hidden="true">
    <div class="modal-dialog m-dialog modal-xl" role="document">
        <div class="modal-content" style="text-align: left">
            <div class="modal-header"><h5 class="modal-title" id="mitigation-not_fully_implemented_form-title-{{ $mitigation->id }}"><span class="rf-modal-icon" aria-hidden="true"><i class="fa fa-tasks"></i></span>Update action progress</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body m-body p-4">
                <div class="form-group" >
                    <label class="text-muted">
                        Please update how much percentage of implementation of this mitigation action completed
                    </label>
                </div>
                <div class="form-group" >
                    <label class="col-sm-12 col-form-label"
                           style="font-size: 13px;" for="target_process">Update the percentage
                    </label>
                    <div class="col-sm-12">
                        <select class="form-control" name="target_process" id="target_process" style="font-size: 13px;">
                            <option value="">Choose the progress</option>
                            @foreach(config('constants.risk_management.mitigation.progresses') as $key => $progress)
                                @if(!in_array($key, ['not_started', 'completed']))
                                    <option value="{{ $key }}">{{ $progress }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <!-- Save button -->
                <div class="risk-form-actions">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-update-not-fully-implemented-mitigation"
                            data-route="{{ route('mitigations.change.progress', $mitigation->id) }}"
                            data-redirect-route="{{ route('mitigations.index') }}">
                        Update
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

