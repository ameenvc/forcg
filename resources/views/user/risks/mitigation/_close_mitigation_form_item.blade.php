@if($risk && !$risk->deleted_at)
@php $factors=['Low'=>1,'Moderate'=>2,'High'=>3];$originalImpact=$factors[$risk->impa]??null;$originalLikelihood=$factors[$risk->like]??null; @endphp
<section class="rf-reduction-card" data-residual-review data-original-score="{{ $originalImpact && $originalLikelihood?$originalImpact*$originalLikelihood:'' }}">
<input type="hidden" name="assessment_versions[{{ $risk->Rid }}]" value="{{ app(\App\Services\RiskAssessment::class)->version($risk) }}">
<h3>{{ $risk->grp_id }} · {{ $risk->riskname }}</h3>
<p>Current assessment: Impact {{ $risk->impa ?: 'Not assessed' }} × Likelihood {{ $risk->like ?: 'Not assessed' }} · {{ $risk->rank ?: 'Not assessed' }}</p>
<div class="rf-residual-assessment-layout">
<div class="rf-reduction-grid">
<div class="form-group"><label for="residual-impact-{{ $risk->Rid }}">Residual impact *</label><select required class="form-control js-impact" id="residual-impact-{{ $risk->Rid }}" name="impacts[{{ $risk->Rid }}]" data-id="{{ $risk->Rid }}"><option value="">Choose impact</option>@foreach(['High'=>3,'Moderate'=>2,'Low'=>1] as $label=>$factor)<option value="{{ $factor }}" {{ (string)old('impacts.'.$risk->Rid)===(string)$factor?'selected':'' }}>{{ $label }}</option>@endforeach</select></div>
<div class="form-group"><label for="residual-likelihood-{{ $risk->Rid }}">Residual likelihood *</label><select required class="form-control js-likelihood" id="residual-likelihood-{{ $risk->Rid }}" name="likelihoods[{{ $risk->Rid }}]" data-id="{{ $risk->Rid }}"><option value="">Choose likelihood</option>@foreach(['High'=>3,'Moderate'=>2,'Low'=>1] as $label=>$factor)<option value="{{ $factor }}" {{ (string)old('likelihoods.'.$risk->Rid)===(string)$factor?'selected':'' }}>{{ $label }}</option>@endforeach</select></div>
</div>
<p data-residual-summary role="status" aria-live="polite">Select both residual factors after reviewing the evidence.</p>
@include('user.risks.shared.residual-matrix')
</div>
<small>Use the approved 3 × 3 criteria. Completion does not automatically mean the risk has reduced.</small>
</section>
@else
<p class="text-muted">A deleted linked risk is excluded from reassessment.</p>
@endif
