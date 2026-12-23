@include('shared.forms.risk-assets')
<!-- Close Mitigating Modal -->
<div class="risk-module-form modal close-mitigating-popup"
     id="modal-close-mitigating-{{ $mitigation->id }}" tabindex="-1" role="dialog"
     aria-labelledby="mitigation-close_mitigation_form-title-{{ $mitigation->id }}" aria-hidden="true">
    <div class="modal-dialog m-dialog modal-xl" role="document">
        <div class="modal-content" style="text-align: left">
            <div class="modal-header"><h5 class="modal-title" id="mitigation-close_mitigation_form-title-{{ $mitigation->id }}"><span class="rf-modal-icon" aria-hidden="true"><i class="fa fa-check-circle"></i></span>Review risk reduction</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
            <form class="risk-module-form" action="{{ route('mitigations.close', $mitigation->id) }}" method="POST">
                @csrf
                @method('put')
                <div class="modal-body m-body p-4">
                    <div class="form-group" >
                        <label class="text-muted">
                            Review the evidence and select residual impact and likelihood for every active linked risk. The server calculates each final rating from the approved 3 × 3 matrix.
                        </label>
                    </div>
                    @include('user.risks.mitigation._close_mitigation_form_item')
                    @if(isset($otherRisks))
                        @foreach($otherRisks as $otherRisk)
                            @include('user.risks.mitigation._close_mitigation_form_item', [
                                'risk' => $otherRisk,
                                'isOtherLinkedRisk' => true
                            ])
                        @endforeach
                    @endif
                    @if(\Illuminate\Support\Facades\Schema::hasColumn('mitigations','closure_review_notes'))
                    <div class="form-group"><label for="closure-review-notes-{{ $mitigation->id }}">Effectiveness review &amp; evidence *</label><textarea required minlength="10" maxlength="5000" class="form-control" name="closure_review_notes" id="closure-review-notes-{{ $mitigation->id }}" rows="3" placeholder="What was checked, evidence or test references, observed results, and why the residual assessment is justified.">{{ old('closure_review_notes') }}</textarea><small>Reference attachments or recorded tests. Explain unchanged or increased exposure as well as any reduction.</small></div>
                    @endif
                    <!-- Save button -->
                    <div class="risk-form-actions">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-close-mitigation">Confirm reviewed closure</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

