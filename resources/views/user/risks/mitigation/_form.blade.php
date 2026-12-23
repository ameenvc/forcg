@include('shared.forms.risk-assets')


<!-- Mitigating Modal -->
<div class="risk-module-form modal new-mitigating-popup risk-workflow-modal" id="modal-mitigating-{{ $riskId }}" data-mitigation-form @if(isset($mitigation)) data-attachment-modal="viewModalAttachment{{ $mitigation->id }}" @endif tabindex="-1" role="dialog"
     aria-labelledby="mitigation-form-title-{{ $riskId }}" aria-hidden="true">
    <div class="modal-dialog m-dialog" role="document">
        <div class="modal-content" style="text-align: left">
            <div class="modal-header" style="border-bottom: 1px solid #e1e6e9; padding: 0.75rem 1rem;">
                <h5 class="modal-title" id="mitigation-form-title-{{ $riskId }}"><span class="rf-modal-icon" aria-hidden="true"><i class="fa fa-tasks"></i></span>{{isset($mitigation)? 'Edit' : 'Add'}} Mitigation Action</h5>
                <div class="block-options">
                    <button type="button" class="btn-block-option" data-dismiss="modal" aria-label="Close">
                        <i class="si si-close"></i>
                    </button>
                </div>
            </div>
            <form class="risk-module-form" action="{{ isset($mitigation) ? route('mitigations.update', $mitigation->id, false) : route('mitigations.store', [], false) }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf
                @if(isset($mitigation))
                    @method('put')
                @endif
                @unless($selectRisk ?? false)
                <input type="hidden" name="risk_id" value="{{ $riskId }}">
                @endunless
                @php
                    $availableRisks = collect($data ?? []);
                    $savedLinks = isset($mitigation) ? (json_decode($mitigation->link_other_risk ?: '[]', true) ?: []) : [];
                    $savedLinks = is_array($savedLinks) ? $savedLinks : [];
                    $primaryRisk = $availableRisks->firstWhere('Rid', $riskId) ?? (isset($mitigation) ? ($mitigation->risk ?? null) : null);
                @endphp
                <div class="modal-body risk-action-grid">
                    <p class="workflow-form-hint">Plan the action, assign an owner and set a due date. Track progress and provide evidence before closure.</p>
                    @if($selectRisk ?? false)
                    <div class="form-group risk-action-wide">
                        <label for="mitigation-primary-risk">Primary risk <span class="text-danger">*</span></label>
                        <select class="form-control" id="mitigation-primary-risk" name="risk_id" required data-mitigation-lookup data-placeholder="Search risk name or ID" aria-describedby="mitigation-risk-help">
                            <option value="">Choose a risk from the register</option>
                            @foreach($availableRisks as $riskItem)
                            <option value="{{ $riskItem->Rid }}" {{ (string)($selectedRiskId ?? '') === (string)$riskItem->Rid ? 'selected' : '' }}>{{ $riskItem->grp_id }} — {{ $riskItem->riskname }}</option>
                            @endforeach
                        </select>
                        <small id="mitigation-risk-help" class="form-text text-muted">Select the main risk this action addresses. You can link other affected risks below.</small>
                    </div>
                    @elseif($primaryRisk)
                    <div class="rf-mitigation-context risk-action-wide"><i class="fa fa-shield-alt" aria-hidden="true"></i><div><small>Primary risk</small><strong>{{ $primaryRisk->grp_id }} — {{ $primaryRisk->riskname }}</strong></div></div>
                    @endif
                    <div class="form-group risk-action-wide">
                        <label for="action_name">Action title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="action_name" name="action_name" required value="{{ $mitigation->action_name ?? '' }}" placeholder="e.g. Qualify an alternative supplier for critical materials">
                    </div>
                    <div class="form-group risk-action-wide">
                        <label for="action_description">Implementation plan &amp; completion criteria</label>
                        <textarea class="form-control" id="action_description" name="action_description" rows="3" aria-describedby="mitigation-plan-help" placeholder="Describe the steps, intended risk reduction and evidence that will demonstrate completion.">{{ $mitigation->action_description ?? '' }}</textarea>
                        <small id="mitigation-plan-help" class="form-text text-muted">State the intended risk reduction and how completion will be verified.</small>
                    </div>
                    <div class="form-group">
                        <label for="owner">Action owner <span class="text-danger">*</span></label>
                        <select data-people-select class="form-control" id="owner" name="owner" required data-mitigation-lookup data-placeholder="Search or choose an owner">
                            <option value="">Choose owner</option>
                            @foreach(($actionOwners ?? []) as $id => $name)<option value="{{ $id }}" {{ isset($mitigation) && (string)$mitigation->owner === (string)$id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="department_id">Responsible department <span class="text-danger">*</span></label>
                        <select class="form-control" id="department_id" name="department_id" required data-mitigation-lookup data-placeholder="Search or choose a department">
                            <option value="">Choose department</option>
                            @foreach(($departments ?? []) as $department)<option value="{{ $department->id }}" {{ isset($mitigation) && (string)$mitigation->department_id === (string)$department->id ? 'selected' : '' }}>{{ $department->departmentname }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="priority_level">Priority <span class="text-danger">*</span></label>
                        <select class="form-control" id="priority_level" name="priority_level" required>
                            <option value="">Choose priority</option>
                            @foreach(config('constants.risk_management.mitigation.priorities') as $value => $name)<option value="{{ $value }}" {{ isset($mitigation) && $mitigation->priority_level == $value ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="due_date">Target completion date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="due_date" name="due_date" required value="{{ $mitigation->due_date ?? '' }}">
                    </div>
                    <div class="form-group risk-action-wide">
                        <label for="link_other_risk">Other affected risks <span class="rf-optional">Optional</span></label>
                        <input type="hidden" name="linked_risks_present" value="1">
                        <select class="form-control" id="link_other_risk" name="link_other_risk[]" multiple data-mitigation-lookup data-placeholder="Search risk name or ID" aria-describedby="mitigation-links-help">
                            @foreach(collect($deletedRisks ?? []) as $riskItem)<option value="{{ $riskItem->Rid }}" {{ array_key_exists($riskItem->Rid, $savedLinks) ? 'selected' : '' }}>{{ $riskItem->grp_id }} — {{ $riskItem->riskname }} (previously linked; deleted)</option>@endforeach
                            @foreach($availableRisks as $riskItem)<option value="{{ $riskItem->Rid }}" {{ array_key_exists($riskItem->Rid, $savedLinks) && (string)$riskItem->Rid !== (string)$riskId ? 'selected' : '' }}>{{ $riskItem->grp_id }} — {{ $riskItem->riskname }}</option>@endforeach
                        </select>
                        <small id="mitigation-links-help" class="form-text text-muted">The primary risk is included automatically. Search by name or ID for any additional risks; leave empty if none apply.</small>
                        @if($availableRisks->isEmpty())<small class="form-text text-muted">No additional register risks are available.</small>@endif
                    </div>
                    <div class="form-group risk-action-wide">
                        <label for="resource_required">Resources needed <span class="rf-optional">Optional</span></label>
                        <div class="rf-resource-options" role="group" aria-label="Resource suggestions">@foreach(config('constants.risk_management.mitigation.resources') as $value => $name)<button type="button" class="btn btn-outline-primary rf-resource-toggle" data-value="{{ $name }}" aria-pressed="false">{{ $name }}</button>@endforeach</div>
                        <input type="text" class="form-control" id="resource_required" name="resource_required" maxlength="255" value="{{ $mitigation->resource_required ?? '' }}" placeholder="e.g. Engineering time, backup equipment, training budget" aria-describedby="mitigation-resource-help">
                        <small id="mitigation-resource-help" class="form-text text-muted">Choose one or more types, then add quantities, skills or other requirements.</small>
                    </div>
                    <div class="form-group">
                        <label for="cost_estimate">Estimated cost <span class="rf-optional">Optional</span></label>
                        <input type="text" class="form-control" id="cost_estimate" name="cost_estimate" maxlength="255" value="{{ $mitigation->cost_estimate ?? '' }}" placeholder="e.g. USD 2,500">
                        <small class="form-text text-muted">Include the currency when entering an estimate.</small>
                    </div>
                    <div class="form-group">
                        <label for="attachment">Supporting attachment <span class="rf-optional">Optional</span></label>
                        <input type="file" class="form-control" id="attachment" name="attachment">
                        <small class="form-text text-muted">Attach the implementation plan or supporting evidence.</small>
                        @if(isset($mitigation) && count($mitigation->attachments))<button type="button" class="btn btn-secondary mt-2" data-dismiss="modal" data-toggle="modal" data-target="#viewModalAttachment{{ $mitigation->id }}">View existing attachments</button>@endif
                    </div>
                    <p class="alert alert-danger risk-action-wide" data-mitigation-errors role="alert" tabindex="-1" hidden></p>
                    <div class="risk-form-actions"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">{{ isset($mitigation) ? 'Save changes' : 'Create action' }}</button></div>
                </div>
            </form>
        </div>
    </div>
</div>

@include('user.risks.mitigation._mitigation_attachment')
@once
<script src="{{ asset('js/risk-mitigation-form.js') }}?v={{ filemtime(public_path('js/risk-mitigation-form.js')) }}"></script>
@endonce
