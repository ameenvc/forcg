<div class="modal fade vendor-evaluation-dialog" id="requestEvaluationModal" tabindex="-1" role="dialog"
     aria-labelledby="requestEvaluationModalLabel" aria-describedby="vendor-evaluation-context" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" data-vendor-evaluation-form data-rubric-readiness="{{ json_encode($rubricReadiness) }}" data-approval-coverage="{{ json_encode($approvalCoverage) }}" method="post" action="{{ route('vendor.request.evaluation') }}">
            @csrf
            <header class="modal-header">
                <div>
                    <h2 class="modal-title" id="requestEvaluationModalLabel">Request evaluation</h2>
                    <p id="vendor-evaluation-context" data-vendor-request-context></p>
                </div>
                <button type="button" class="btn vendor-evaluation-close" data-dismiss="modal" aria-label="Close">
                    <i class="fa fa-times" aria-hidden="true"></i>
                </button>
            </header>

            <div class="modal-body">
                <div class="flash-msg" role="status" aria-live="polite"></div>
                <section class="vendor-evaluation-section" aria-labelledby="vendor-request-settings">
                    <h3 id="vendor-request-settings">Request details</h3>
                    <div>
                        <label for="mode">Action</label>
                        <select class="form-control" id="mode" aria-describedby="vendor-error-mode">
                            <option value="request">Request a new evaluation</option>
                            <option value="reassign">Reassign unfinished roles</option>
                        </select>
                        <div class="label-invalid error-mode" id="vendor-error-mode"></div>
                    </div>
                    <div class="vendor-evaluation-grid" data-new-evaluation>
                        <div>
                            <label for="rubric_type">Evaluation type</label>
                            <select class="form-control" id="rubric_type" aria-describedby="vendor-error-rubric-type" required>
                                <option value="product">Product</option>
                                <option value="service">Service provider</option>
                            </select>
                            <div class="label-invalid error-rubric_type" id="vendor-error-rubric-type"></div>
                        </div>
                        <div>
                            <label for="due_date">Cycle due date</label>
                            <input type="date" class="form-control" id="due_date" min="{{ today()->toDateString() }}" aria-describedby="vendor-error-due-date" required>
                            <div class="label-invalid error-due_date" id="vendor-error-due-date"></div>
                        </div>
                    </div>
                    <div data-evaluation-reason hidden>
                        <label for="reason">Reason</label>
                        <textarea class="form-control" id="reason" rows="2" maxlength="1000" aria-describedby="vendor-error-reason" disabled required></textarea>
                        <div class="label-invalid error-reason" id="vendor-error-reason"></div>
                    </div>
                </section>

                <section class="vendor-evaluation-section" aria-labelledby="vendor-request-assignments">
                    <h3 id="vendor-request-assignments">Evaluator assignments</h3>
                    <div class="vendor-evaluation-grid vendor-evaluation-assignees">
                        @foreach(['end_user_id' => 'End User', 'system_compliance_user_id' => 'System and Compliance', 'supply_chain_representative_user_id' => 'Supply Chain'] as $field => $label)
                            <div>
                                <label for="{{ $field }}">{{ $label }}</label>
                                <select data-people-select class="form-control" id="{{ $field }}" aria-describedby="vendor-error-{{ $field }}" required>
                                    <option value="">Select a person</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <small data-assignment-status></small>
                                <div class="label-invalid error-{{ $field }}" id="vendor-error-{{ $field }}"></div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mb-0 mt-2" data-vendor-request-readiness aria-live="polite"></p>
                    <p class="mb-0" data-vendor-approval-coverage aria-live="polite"></p>
                </section>
            </div>

            <footer class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary js-submit-request">Request evaluation</button>
            </footer>
        </form>
    </div>
</div>
