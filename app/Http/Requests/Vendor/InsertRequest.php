<?php

namespace App\Http\Requests\Vendor;

use App\Services\VendorWorkflow;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsertRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return \Illuminate\Support\Facades\Gate::allows('vendor-create-records');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    protected function prepareForValidation()
    {
        if (auth('admin')->check()) {
            foreach (['vendor_account_number', 'vendor_legal_entity'] as $field) {
                $value = $this->input($field);
                if (is_string($value)) $this->merge([$field => strtoupper(trim($value)) ?: null]);
            }
        }
    }

    public function rules()
    {
        $rules = [
            "vendorname" => ['required', 'string', 'max:255'],
            "vendorgroup" => ['required', 'string', 'in:Existing,New'],
            "vendorappr" => ['exclude_unless:vendorgroup,Existing', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            "vendorscope" => ['required', 'string', 'max:255'],
            "vendoradd" => ['required', 'integer', 'exists:countries,id'],
            "vendorloc" => ['required', 'string', 'max:255'],
            "vendorcontact" => ['required', 'string', 'max:255'],
            "contact_name" => ['nullable', 'string', 'max:150'],
            "prior_approval_reference" => ['exclude_unless:vendorgroup,Existing', 'required', 'string', 'max:150'],
            "trial_order_reference" => ['exclude_unless:vendor_trial,yes', 'nullable', 'string', 'max:150'],
            "vendoremail" => ['required', 'email', 'max:320'],
            "has_certificate" => ['required', 'in:yes,no'],
            "vendor_iso" => ['exclude_unless:has_certificate,yes', 'required', 'array', 'min:1'],
            "vendor_iso.*" => ['required', 'integer', 'distinct', 'exists:standards,id'],
            "vendor_yoe" => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if ((int) $value !== 0 && ((int) $value < config('constants.vendor.start_year') || (int) $value > now()->year)) {
                    $fail('Select a valid year of establishment.');
                }
            }],
            "vendortype" => ['required', 'in:critical,semi_critical,non_critical'],
            "vendor_eval" => ['required', Rule::in(array_keys(VendorWorkflow::EVALUATION_MONTHS))],
            "vendor_trial" => ['exclude_unless:vendorgroup,New', 'required', 'in:yes,no'],
            "vendoroutcome" => ['exclude_unless:vendor_trial,yes', 'required', 'in:good,satisfactory,poor'],
            "vendorbasis_appr" => ['exclude_unless:vendorgroup,Existing', 'required', 'array', 'min:1'],
            "vendorbasis_appr.*" => ['required', 'distinct', 'in:based_on_past_experience,trial_order,suggested_by_customer,sole_supplier,cost_effective,reputed_company'],
            "vendorbasis_add" => ['exclude_unless:vendorgroup,New', 'required', 'array', 'min:1'],
            "vendorbasis_add.*" => ['required', 'distinct', 'in:suggested_by_customer,single_source,economical_cost_effective,reputed_company_brand_agency,suggested_by_management'],
            "vendorcomments" => ['nullable', 'string', 'max:1000'],
        ];
        if (auth('admin')->check() && \Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number')) {
            $rules['vendor_legal_entity'] = ['required_with:vendor_account_number', 'nullable', 'string', 'max:80'];
            $rules['vendor_account_number'] = ['required_with:vendor_legal_entity', 'nullable', 'string', 'max:80',
                \Illuminate\Validation\Rule::unique('vendor')->where('vendor_legal_entity', $this->input('vendor_legal_entity')),
            ];
        }
        return $rules;
    }

    public function messages()
    {
        return [
            'vendorappr.required' => 'Enter the previous approval date.',
            'vendor_iso.required' => 'Choose at least one certified ISO standard.',
        ];
    }

    public function attributes()
    {
        return [
            'vendorname' => 'vendor name',
            'vendorgroup' => 'vendor registration type',
            'vendorscope' => 'vendor scope',
            'vendoradd' => 'country',
            'vendorloc' => 'location',
            'vendoremail' => 'email',
            'vendorcontact' => 'contact',
            'has_certificate' => 'vendor certified',
            'vendor_yoe' => 'year of establishment',
            'vendortype' => 'vendor type',
            'vendorbasis_appr' => 'basis of approval',
            'vendor_trial' => 'any trial order made',
            'vendoroutcome' => 'what was the outcome of the trial order',
            'vendorbasis_add' => 'reason for adding the vendor',
            'vendorcomments' => 'comments',
        ];
    }
}
