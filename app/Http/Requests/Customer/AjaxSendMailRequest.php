<?php

namespace App\Http\Requests\Customer;

use App\Rules\CommaSeparatedEmailsRule;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class AjaxSendMailRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize():bool
    {
        return \Illuminate\Support\Facades\Gate::allows('customer-send-survey');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules():array
    {
        return [
            'type' => ['required','string','in:product,service,project'],
            'id' => ['required','integer',Rule::exists('customer', 'id')->where(function ($query) {
                return $query->where('is_deleted', false);
            })],
            'customer_emails' => ['bail', 'required', 'string', 'max:2000', new CommaSeparatedEmailsRule()]
        ];
    }

    protected function prepareForValidation(): void
    {
        $emails = $this->input('customer_emails');
        if (is_string($emails)) {
            $this->merge(['customer_emails' => implode(',', array_filter(array_map('trim', explode(',', $emails))))]);
        }
    }
}
