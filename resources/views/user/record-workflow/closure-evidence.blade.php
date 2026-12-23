<fieldset class="record-closure-evidence" data-record-closure-evidence>
    <legend class="h5">Closure evidence</legend>
    <div class="record-closure-fields">
        <label>Effectiveness outcome <span class="text-danger" aria-hidden="true">*</span>
            <select name="effectiveness" class="form-control" required>
                <option value="">Choose outcome</option>
                <option value="effective">Effective</option>
                <option value="ineffective">Ineffective · return for follow-up</option>
                @if($closureComplaint)<option value="not_required">Corrective action was not required</option>@endif
            </select>
        </label>
        <label>Verification evidence <span class="text-danger" aria-hidden="true">*</span>
            <textarea name="verification_evidence" class="form-control" required maxlength="4000" rows="2" placeholder="Describe what was verified, the result, or why corrective action was not required."></textarea>
        </label>
        <label>Could similar issues exist elsewhere? <span class="text-danger" aria-hidden="true">*</span>
            <select name="similar_issues" class="form-control" required>
                <option value="">Choose decision</option>
                <option value="found">Similar issues identified</option>
                <option value="not_found">Checked and none identified</option>
                <option value="not_applicable">Not applicable</option>
            </select>
        </label>
        <label>Does the risk register need updating? <span class="text-danger" aria-hidden="true">*</span>
            <select name="risk_update" class="form-control" required>
                <option value="">Choose decision</option>
                <option value="required">Update required</option>
                <option value="not_required">No update required</option>
            </select>
        </label>
        <label>Recurrence and risk review notes <span class="text-danger" aria-hidden="true">*</span>
            <textarea name="recurrence_notes" class="form-control" required maxlength="2000" rows="2" placeholder="Record the scope checked, relevant case references and any follow-up needed."></textarea>
        </label>
        <label>Related risk ID (optional)
            <input name="related_risk_id" type="number" min="1" class="form-control">
        </label>
        <label>Related case type (optional)
            <select name="related_case_type" class="form-control">
                <option value="">Choose type</option>
                <option value="corrective">Corrective action</option>
                <option value="complaint">Complaint</option>
            </select>
        </label>
        <label>Related case ID (optional)
            <input name="related_case_id" type="number" min="1" class="form-control">
        </label>
        @if($closureComplaint)
            <label>Customer response outcome <span class="text-danger" aria-hidden="true">*</span>
                <select name="customer_outcome" class="form-control" required>
                    <option value="">Choose outcome</option>
                    <option value="communicated">Final response communicated</option>
                    <option value="disputed">Customer disputed the decision · keep open</option>
                    <option value="not_sent">Response not sent</option>
                </select>
            </label>
            <label>Response date <input class="form-control" name="customer_response_date" type="date"></label>
            <label>Response channel <input class="form-control" name="customer_channel" maxlength="100" placeholder="Email, phone, letter or portal"></label>
            <label>Final response or reason no response was sent <span class="text-danger" aria-hidden="true">*</span>
                <textarea name="customer_response" class="form-control" required maxlength="4000" rows="2"></textarea>
            </label>
        @endif
    </div>
</fieldset>
