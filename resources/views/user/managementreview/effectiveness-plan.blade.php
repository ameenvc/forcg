<details class="management-review-effectiveness mt-2" @if($planDue || $planEvidence) open @endif>
    <summary>Plan an effectiveness check</summary>
    <div class="form-group mt-2">
        <label for="check-date-{{ $planKey }}">Check date</label>
        <input type="date" class="form-control" id="check-date-{{ $planKey }}" name="effectiveness_due" value="{{ $planDue }}">
    </div>
    <div class="form-group">
        <label for="check-evidence-{{ $planKey }}">Expected evidence</label>
        <textarea class="form-control" id="check-evidence-{{ $planKey }}" name="expected_evidence" rows="2" maxlength="10000">{{ $planEvidence }}</textarea>
    </div>
</details>
