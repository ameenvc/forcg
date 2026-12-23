<?php

namespace App\Http\Requests\Vendor;

use App\Services\VendorWorkflow;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EditRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    protected function prepareForValidation()
    {
        if (!auth('admin')->check()) {
            return;
        }
        foreach (['vendor_account_number', 'vendor_legal_entity'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => strtoupper(trim($this->input($field))) ?: null]);
            }
        }
    }

    public function rules()
    {
        $rules = [
            "vendor_id" => ['required', 'integer', 'exists:vendor,id'],
            'contact_name' => 'nullable|string|max:150',
            'prior_approval_reference' => 'nullable|string|max:150',
            'trial_order_reference' => 'nullable|string|max:150',
            "vendorname" => ['required', 'string', 'max:255'],
            "vendorappr" => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            "vendorscope" => ['required', 'string', 'max:255'],
            "vendoradd" => ['required', 'integer', 'exists:countries,id'],
            "vendorloc" => ['required', 'string', 'max:255'],
            "vendoremail" => ['required', 'email', 'max:320'],
            "vendorcontact" => ['required', 'string', 'max:255'],
            "has_certificate" => ['required', 'in:yes,no'],
            "vendor_iso" => ['required_if:has_certificate,yes', 'array'],
            "vendor_iso.*" => ['required', 'exists:standards,id'],
            // "vendor_yoe" => ['required', 'digits:4', 'integer', 'min:' . config('constants.vendor.start_year'), 'max:' . (date("Y") + 1)],
            "vendor_yoe" => ['nullable'],
            "vendortype" => ['required', 'in:critical,semi_critical,non_critical'],
            "vendor_eval" => ['required', Rule::in(array_keys(VendorWorkflow::EVALUATION_MONTHS))],
            "vendor_trial" => ['nullable', 'in:yes,no'],
            "vendoroutcome" => ['nullable', 'in:good,satisfactory,poor'],
            "vendorbasis_appr" => ['nullable', 'array'],
            "vendorbasis_appr.*" => ['nullable', 'in:based_on_past_experience,trial_order,suggested_by_customer,sole_supplier,cost_effective,reputed_company'],
            "vendorbasis_add" => ['nullable', 'array'],
            "vendorbasis_add.*" => ['nullable', 'in:suggested_by_customer,single_source,economical_cost_effective,reputed_company_brand_agency,suggested_by_management'],
            "vendorcomments" => ['nullable', 'string', 'max:1000'],
        ];

        if (auth('admin')->check() && \Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number')) {
            $rules['vendor_legal_entity'] = ['required_with:vendor_account_number', 'nullable', 'string', 'max:80'];
            $rules['vendor_account_number'] = ['required_with:vendor_legal_entity', 'nullable', 'string', 'max:80',
                Rule::unique('vendor')->where('vendor_legal_entity', $this->input('vendor_legal_entity'))
                    ->ignore((int) $this->input('vendor_id')),
            ];
        }

        return $rules;
    }
}
