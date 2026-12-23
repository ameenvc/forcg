@extends('layouts.multiselect')
@section('content')
@php
    $editing = isset($editVendor);
    $approving = $approving ?? false;
    $reviewing = $reviewing ?? false;
    $title = $reviewing ? 'Review vendor' : ($approving ? 'Approve vendor' : ($editing ? 'Edit vendor' : 'Add vendor'));
    $submitUrl = $reviewing ? route('vendor.review') : ($approving ? route('vendor.approve') : url($editing ? '/user/vendor/edit' : '/user/vendor/submit'));
    $approvalDateRequired = !$editing || $approving;
    $formValues = $formValues ?? [];
    $valueFor = function (string $field, $fallback = null) use ($editing, $formValues) {
        $default = $editing && old('vendor_id') === null ? ($formValues[$field] ?? $fallback) : $fallback;
        if ($editing && $field === 'vendorgroup') {
            return $formValues[$field];
        }

        return !$editing || old('vendor_id') !== null ? old($field, $default) : $default;
    };
@endphp
<div class="content cgbod-form risk-register risk-module-page vendor-page vendor-add-workspace">
    @include('user.vendor.workspace-header', ['vendorTitle' => $title, 'vendorEmbeddedHeader' => true])
<div class="vendor-add-page vendor-page-body">
    @if(session('msg'))
        <div class="alert alert-primary" role="status">{!! session('msg') !!}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Check the highlighted fields and try again.</div>
    @endif
    <form class="vendor-form-panel vendor-add-form" action="{{ $submitUrl }}" method="POST">
        @csrf
        @if($editing)
            <input type="hidden" name="vendor_id" value="{{ $editVendor->id }}">
        @endif
        <p class="vendor-add-required"><span class="text-danger">*</span> Required fields</p>
        <section class="vendor-add-section">
            <h2><i class="fa fa-building" aria-hidden="true"></i> Company details</h2>
            <div class="vendor-add-grid">
                <div class="vendor-add-field">
                    <label for="vendorname">Vendor name<span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('vendorname') is-invalid @enderror"
                        value="{{ $valueFor('vendorname') }}"
                        id="vendorname" name="vendorname" required maxlength="255" placeholder="Enter vendor name">
                    @error('vendorname')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="vendor-add-field">
                    <label for="vendorgroup">Vendor registration type<span class="text-danger">*</span></label>
                    <select class="form-control @error('vendorgroup') is-invalid @enderror"
                            name="vendorgroup" @if($editing) disabled @endif id="vendorgroup" required>
                        <option value="" {{ !$valueFor('vendorgroup') ? 'selected' : '' }}
                            disabled>Choose</option>
                        <option value="Existing" {{ $valueFor('vendorgroup') == 'Existing' ? 'selected' : '' }}>Existing vendor</option>
                        @if($editing && !in_array($valueFor('vendorgroup'), ['New', 'Existing'], true))
                            <option selected value="{{ $valueFor('vendorgroup') }}">{{ $valueFor('vendorgroup') ?: 'Unspecified' }}</option>
                        @endif
                        <option value="New" {{ $valueFor('vendorgroup') == 'New' ? 'selected' : '' }}>New vendor</option>
                    </select>
                    @error('vendorgroup')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="vendor-add-grid" data-vendor-show="registered">
                <div class="vendor-add-field vendor-add-field-wide">
                    <label for="vendorscope">Products or services<span class="text-danger">*</span></label>
                    <textarea class="form-control @error('vendorscope') is-invalid @enderror"
                        id="vendorscope" name="vendorscope" required
                        maxlength="255" placeholder="Describe what the vendor supplies">{{ $valueFor('vendorscope') }}</textarea>
                    @error('vendorscope')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="vendor-add-field">
                    <label for="vendoradd">Country<span class="text-danger">*</span></label>
                    <select class="js-select2 form-control @error('vendoradd') is-invalid @enderror" id="vendoradd" name="vendoradd"
                            data-placeholder="Choose a country">
                        <option></option>
                        @foreach($countries as $value)
                            <option value="{{$value->id}}" {{ $valueFor('vendoradd') == $value->id ? 'selected' : ''  }}>
                            {{ $value->country_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('vendoradd')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="vendor-add-field">
                    <label for="vendorloc">City or location<span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('vendorloc') is-invalid @enderror" id="vendorloc"
                        value="{{ $valueFor('vendorloc') }}"
                        name="vendorloc" required maxlength="255" placeholder="Enter location">
                    @error('vendorloc')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="vendor-add-field">
                    <label for="vendoremail">Email<span class="text-danger">*</span></label>
                    <input type="email" class="form-control @error('vendoremail') is-invalid @enderror" id="vendoremail"
                        value="{{ $valueFor('vendoremail') }}"
                        name="vendoremail" required maxlength="320" placeholder="Enter email">
                    @error('vendoremail')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="vendor-add-field">
                    <label for="contact_name">Contact person</label>
                    <input class="form-control @error('contact_name') is-invalid @enderror" id="contact_name" name="contact_name" @if($approving) readonly @endif
                           value="{{ $valueFor('contact_name') }}" maxlength="150">

                    @error('contact_name')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
                <div class="vendor-add-field">
                    <label for="vendorcontact">Contact number<span class="text-danger">*</span></label>
                    <input type="tel" class="form-control @error('vendorcontact') is-invalid @enderror" id="vendorcontact"
                        value="{{ $valueFor('vendorcontact') }}"
                        name="vendorcontact" required maxlength="255" placeholder="Enter contact">
                    @error('vendorcontact')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="vendor-add-field">
                    <label for="vendor_yoe">Year established</label>
                    <select class="js-select2 form-control @error('vendor_yoe') is-invalid @enderror"
                            name="vendor_yoe" id="vendor_yoe" data-placeholder="Choose year">
                        <option></option>
                        <option value="0">Choose year</option>
                        @for($year= date('Y'); $year >= config('constants.vendor.start_year'); $year--)
                            <option
                                {{ $valueFor('vendor_yoe') == $year ? 'selected' : '' }}
                                value="{{ $year }}">{{ $year }}</option>
                        @endfor
                    </select>
                    @error('vendor_yoe')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>
        <section class="vendor-add-section" data-vendor-show="registered">
            <h2><i class="fa fa-clipboard-check" aria-hidden="true"></i> Qualification and evaluation</h2>
            <div class="vendor-add-grid vendor-add-qualification-grid">
                @php
                    $vendorType = [
                        'critical' => 'Critical',
                        'semi_critical' => 'Semi-critical',
                        'non_critical' => 'Non-critical'
                    ]
                @endphp
                <fieldset class="vendor-add-field">
                    <legend>Vendor criticality<span class="text-danger">*</span></legend>
                    <div class="vendor-add-options">
                        @foreach($vendorType as $key => $value)
                            <label><input type="radio"
                                {{ $valueFor('vendortype') == $key ? 'checked' : '' }}
                                name="vendortype" required id="vendortype{{$key}}" value="{{ $key }}">
                                <span class="font-w600">{{ $value }}</span></label>
                        @endforeach
                    </div>
                    @error('vendortype')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </fieldset>
                <div class="vendor-add-field">
                    <label for="vendor_eval">Evaluation frequency<span class="text-danger">*</span></label>
                    <select class="form-control @error('vendor_eval') is-invalid @enderror" name="vendor_eval" required
                            id="vendor_eval">
                        <option value="" disabled {{ $valueFor('vendor_eval') ? '' : 'selected' }}>Choose frequency</option>
                        @include('user.vendor.frequency-options', ['selectedFrequency' => $valueFor('vendor_eval')])
                    </select>
                    @error('vendor_eval')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <fieldset class="vendor-add-field">
                    <legend>Is this vendor certified<span class="text-danger">*</span></legend>
                    <div class="vendor-add-options">
                        <label><input class="@error('has_certificate') is-invalid @enderror" type="radio"
                            {{ $valueFor('has_certificate') == 'yes' ? 'checked' : '' }}
                            name="has_certificate" required
                            id="has_certificate_yes" value="yes"><span class="font-w600">Yes</span></label>
                        <label><input class="@error('has_certificate') is-invalid @enderror"
                            {{ $valueFor('has_certificate') == 'no' ? 'checked' : '' }}
                            type="radio" name="has_certificate" required
                            id="has_certificate_no" value="no"><span class="font-w600">No</span></label>
                    </div>
                    @error('has_certificate')
                        <div><span class="text-danger">{{ $message }}</span></div>
                    @enderror
                </fieldset>
                <div class="vendor-add-field-wide" data-vendor-show="certified">
                    <fieldset class="vendor-add-field vendor-add-field-wide">
                        <legend>Certified ISO standards<span class="text-danger">*</span></legend>
                        <div class="vendor-add-options">
                            @foreach($certificateStandard as $s)
                                <label class="form-check-label vendor_iso">
                                    <input class="has-cer"
                                        {{ in_array($s->id, (array) $valueFor('vendor_iso', [])) ? 'checked' : '' }}
                                    type="checkbox" name="vendor_iso[]" value="{{ $s->id }}"><span>{{ $s->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('vendor_iso')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </fieldset>
                </div>
            </div>
        </section>
        <section class="vendor-add-section" data-vendor-show="existing">
            <h2><i class="fa fa-check-circle" aria-hidden="true"></i> Previous approval</h2>
            @unless($editing)
                <p class="mx-3 mt-3 mb-0">Existing vendors are eligible for evaluation as soon as their prior approval details are saved.</p>
            @endunless
            <div class="vendor-add-grid">
                <div class="vendor-add-field">
                    <label for="vendorappr">Previous approval date
                        @if($approvalDateRequired)<span class="text-danger">*</span>@endif
                    </label>
                    <input class="form-control @error('vendorappr') is-invalid @enderror"
                        value="{{ $valueFor('vendorappr') }}"
                        type="date" data-native-date id="vendorappr" name="vendorappr" aria-describedby="vendorappr-help"
                        @if($approvalDateRequired) required @endif max="{{ today()->toDateString() }}">
                    <small class="form-text text-muted" id="vendorappr-help">Select the original approval date. Dates through today are accepted.</small>
                    @error('vendorappr')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="vendor-add-field">
                    <label for="prior_approval_reference">Previous approval reference
                        @if(!$editing)<span class="text-danger">*</span>@endif
                    </label>
                    <input class="form-control @error('prior_approval_reference') is-invalid @enderror" id="prior_approval_reference" name="prior_approval_reference" @if($approving) readonly @endif
                           value="{{ $valueFor('prior_approval_reference') }}" maxlength="150" @if(!$editing) required @endif>
                    <small class="form-text text-muted">For example, an approval record number or approved supplier list reference.</small>
                    @error('prior_approval_reference')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
                @php
                    $basicOfApproval = [
                        'based_on_past_experience' => 'Based on past experience',
                        'trial_order' => 'Trial order',
                        'suggested_by_customer' => 'Suggested by customer',
                        'sole_supplier' => 'Sole supplier',
                        'cost_effective' => 'Cost effective',
                        'reputed_company' => 'Reputed company'
                    ]
                @endphp
                <fieldset class="vendor-add-field vendor-add-field-wide">
                    <legend>Basis of approval<span class="text-danger">*</span></legend>
                    <div class="vendor-add-options">
                        @foreach($basicOfApproval as $key => $value)
                            <label class="form-check-label">
                                <input type="checkbox"
                                    {{ in_array($key, (array) $valueFor('vendorbasis_appr', [])) ? 'checked' : '' }}
                                    name="vendorbasis_appr[]" id="vendorbasis_appr{{$key}}"
                                    value="{{ $key }}">
                                <span>{{ $value }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('vendorbasis_appr')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                    @error('vendorbasis_appr.*')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </fieldset>
            </div>
        </section>
        <section class="vendor-add-section" data-vendor-show="new">
            <h2><i class="fa fa-tasks" aria-hidden="true"></i> Trial and selection</h2>
            <div class="vendor-add-grid">
                <div class="vendor-add-field">
                    <label for="vendor_trial">Was a trial order placed?<span class="text-danger">*</span></label>
                    <select class="form-control @error('vendor_trial') is-invalid @enderror"
                            name="vendor_trial" id="vendor_trial" required>
                        <option value="" disabled {{ $valueFor('vendor_trial') ? '' : 'selected' }}>Choose</option>
                        <option value="yes" {{ $valueFor('vendor_trial') == 'yes' ? 'selected' : '' }}>Yes</option>
                        <option value="no" {{ $valueFor('vendor_trial') == 'no' ? 'selected' : '' }}>No</option>
                    </select>
                    @error('vendor_trial')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div data-vendor-show="trial">
                    @php
                        $trialOutcome = [
                            'good' => 'Good',
                            'satisfactory' => 'Satisfactory',
                            'poor' => 'Poor'
                        ]
                    @endphp
                    <fieldset class="vendor-add-field">
                        <legend>Trial order outcome<span class="text-danger">*</span></legend>
                        <div class="vendor-add-options">
                            @foreach($trialOutcome as $key => $value)
                                <label><input type="radio"
                                    {{ $valueFor('vendoroutcome') == $key ? 'checked' : '' }}
                                    name="vendoroutcome" required id="vendoroutcome{{$key}}" value="{{ $key }}">
                                    <span class="font-w600">{{ $value }}</span></label>
                            @endforeach
                        </div>
                        @error('vendoroutcome')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </fieldset>
                </div>
                <div data-vendor-show="trial">
                <div class="vendor-add-field">
                    <label for="trial_order_reference">Trial order reference</label>
                    <input class="form-control @error('trial_order_reference') is-invalid @enderror" id="trial_order_reference" name="trial_order_reference" @if($approving) readonly @endif
                           value="{{ $valueFor('trial_order_reference') }}" maxlength="150">
                    <small class="form-text text-muted">Enter the trial PO or evaluation record number if available.</small>
                    @error('trial_order_reference')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
                </div>
                @php
                    $additionOfNewVendor = [
                        'suggested_by_customer' => 'Suggested by customer',
                        'single_source' => 'Single source',
                        'economical_cost_effective' => 'Economical/cost effective',
                        'reputed_company_brand_agency' => 'Reputed company/brand/agency',
                        'suggested_by_management' => 'Suggested by management'
                    ]
                @endphp
                <fieldset class="vendor-add-field vendor-add-field-wide">
                    <legend>Reason for adding the vendor<span class="text-danger">*</span></legend>
                    <div class="vendor-add-options">
                        @foreach($additionOfNewVendor as $key => $value)
                            <label class="form-check-label">
                                <input type="checkbox"
                                    {{ in_array($key, (array) $valueFor('vendorbasis_add', [])) ? 'checked' : '' }}
                                    name="vendorbasis_add[]"
                                    id="vendorbasis_add{{ $key }}" value="{{ $key }}"><span>{{ $value }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('vendorbasis_add')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                    @error('vendorbasis_add.*')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </fieldset>
            </div>
        </section>
        <section class="vendor-add-section" data-vendor-show="registered">
            <h2><i class="fa fa-file-alt" aria-hidden="true"></i> Supporting information</h2>
            <div class="vendor-add-grid">
                @if(($canSetIdentity ?? false) || ($showIdentity ?? false))
                <div class="vendor-add-field">
                    <label for="vendor_account_number">ERP vendor account</label>
                    <input class="form-control @error('vendor_account_number') is-invalid @enderror" id="vendor_account_number" name="vendor_account_number" @if($approving || !($canSetIdentity ?? false)) readonly @endif
                           value="{{ $valueFor('vendor_account_number') }}" maxlength="80">
                    @if(($canSetIdentity ?? false) && !$approving)<small class="form-text text-muted">Leave both ERP fields blank if the account is not verified.</small>@endif
                    @error('vendor_account_number')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
                <div class="vendor-add-field">
                    <label for="vendor_legal_entity">ERP legal entity</label>
                    <input class="form-control @error('vendor_legal_entity') is-invalid @enderror" id="vendor_legal_entity" name="vendor_legal_entity" @if($approving || !($canSetIdentity ?? false)) readonly @endif
                           value="{{ $valueFor('vendor_legal_entity') }}" maxlength="80">

                    @error('vendor_legal_entity')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
                @endif
                @if($approving)
                    @foreach(['Submission notes' => $editVendor->comments_of_added_person, 'Reviewer notes' => $editVendor->comments_of_reviewed_person] as $label => $note)
                        @if(filled($note))
                            <div class="vendor-add-field vendor-add-field-wide">
                                <strong>{{ $label }}</strong>
                                <p class="mb-0" style="white-space: pre-wrap">{{ $note }}</p>
                            </div>
                        @endif
                    @endforeach
                @endif
                <div class="vendor-add-field vendor-add-field-wide">
                    <label for="vendorcomments">{{ $reviewing ? 'Review notes' : ($approving ? 'Approval notes' : 'Notes for the reviewer') }}</label>
                    <textarea class="form-control" id="vendorcomments" name="vendorcomments" maxlength="1000">{{ $valueFor('vendorcomments') }}</textarea>
                    @error('vendorcomments')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>
        <div class="vendor-add-actions">
            <a class="btn btn-outline-primary" href="{{ route($approving ? 'vendor.my-evaluations' : 'vendor.index') }}">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa fa-check" aria-hidden="true"></i> {{ $reviewing ? 'Complete review' : ($approving ? 'Approve vendor' : ($editing ? 'Save changes' : 'Save vendor')) }}</button>
        </div>
    </form>
    @if($approving)
        <form class="vendor-form-panel vendor-add-form mt-3" method="post" action="{{ route('vendor.return', $editVendor->id) }}">
            @csrf
            <section class="vendor-add-section">
                <h2>Return for changes</h2>
                <div class="vendor-add-grid">
                    <div class="vendor-add-field vendor-add-field-wide">
                        <label for="vendor-return-reason">Reason<span class="text-danger">*</span></label>
                        <textarea class="form-control @error('reason') is-invalid @enderror" id="vendor-return-reason" name="reason" required maxlength="1000">{{ old('reason') }}</textarea>
                        @error('reason')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>
            <div class="vendor-add-actions"><button class="btn btn-outline-primary" type="submit">Return for changes</button></div>
        </form>
    @endif
</div>
</div>
<script>
(() => {
    const form = document.querySelector('.vendor-add-form');
    const selected = name => form.querySelector('input[name= + name + ]:checked')?.value;
    const refresh = () => {
        const group = form.elements.vendorgroup.value;
        const isNew = group === 'New';
        const isExisting = group === 'Existing';
        const visible = {
            registered: isNew || isExisting || Boolean(form.elements.vendor_id),
            existing: isExisting,
            new: isNew,
            certified: selected('has_certificate') === 'yes',
            trial: isNew && selected('vendor_trial') === 'yes',
        };
        form.querySelectorAll('[data-vendor-show]').forEach(section => {
            section.hidden = !visible[section.dataset.vendorShow];
        });
        form.querySelectorAll('[data-vendor-show] :is(input, select, textarea)').forEach(control => {
            control.disabled = Boolean(control.closest('[data-vendor-show][hidden]'));
        });
    };
    form.addEventListener('change', refresh);
    refresh();
})();
</script>
@endsection
