<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class RequestEvaluationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return app(\App\Services\VendorWorkflow::class)->canRequestEvaluation();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'vendor_ids' => 'required|array|max:100',
            'mode' => 'required|in:request,reassign,restart',
            'reason' => 'required_if:mode,reassign,restart|nullable|string|max:1000',
            'rubric_type' => 'required_unless:mode,reassign|nullable|in:product,service',
            'due_date' => 'required_unless:mode,reassign|nullable|date_format:Y-m-d|after_or_equal:today',
            'vendor_ids.*' => 'required|integer|distinct|exists:vendor,id',
            'end_user_id' => 'required_unless:mode,reassign|nullable|integer|exists:users,id,deleted_at,NULL',
            'system_compliance_user_id' => 'required_unless:mode,reassign|nullable|integer|exists:users,id,deleted_at,NULL',
            'supply_chain_representative_user_id' => 'required_unless:mode,reassign|nullable|integer|exists:users,id,deleted_at,NULL'
        ];
    }

    /**
     * Get the error messages for the defined validation rules.*
     * @return array
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'errors' => $validator->errors(),
            'success' => false
        ], 422));
    }

    /**
     * @return string[]
     */
    public function attributes()
    {
        return [
            'vendor_ids' => 'vendor list',
            'end_user_id' => 'end user',
            'system_compliance_user_id' => 'system & compliance',
            'supply_chain_representative_user_id' => 'supply chain representative',
        ];
    }
}
