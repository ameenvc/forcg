<section class="risk-form-section cgbod-form-section compliance-discovery" id="legal-discovery" data-legal-discovery data-endpoint="{{ route('compliance.ai.discover') }}">
@include('shared.forms.section-heading',['number'=>'01','headingId'=>'legal-discovery-title','title'=>'Find legal requirements','description'=>'Research potential obligations for your location and operations, then review a suggestion before using it.'])
<div class="row">
<div class="form-group col-md-6"><label for="legal-country">Country</label><input id="legal-country" class="form-control" maxlength="100" placeholder="e.g. Saudi Arabia" autocomplete="country-name" data-research="country"></div>
<div class="form-group col-md-6"><label for="legal-region">State / province / region <span class="text-muted">(optional)</span></label><input id="legal-region" class="form-control" maxlength="190" placeholder="e.g. Eastern Province" data-research="region"></div>
<div class="form-group col-md-6"><label for="legal-industry">Industry</label><input id="legal-industry" class="form-control" maxlength="190" placeholder="e.g. metal recycling and manufacturing" data-research="industry"></div>
<div class="form-group col-md-6"><label for="legal-activities">Activities and scope</label><textarea id="legal-activities" class="form-control" rows="3" maxlength="2000" placeholder="Describe your operations, products and permits to investigate." data-research="activities"></textarea></div>
</div>
<p class="compliance-discovery-note">Suggestions identify possible obligations, not confirmed applicability. Check the official source, effective date and your site’s scope before saving.</p>
<button type="button" class="btn compliance-primary" data-discover {{ config('compliance_ai.enabled')&&config('compliance_ai.key')?'':'disabled' }}>Find requirements with AI</button>
@unless(config('compliance_ai.enabled')&&config('compliance_ai.key'))
<p class="compliance-discovery-note">AI research needs to be enabled by your administrator. You can complete the form manually below.</p>
@endunless
<p data-research-status role="status" aria-live="polite"></p>
<div data-research-results class="compliance-discovery-results"></div>
</section>
