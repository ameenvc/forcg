<?php

namespace App\Http\Requests\ManagementReview;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddManagementReviewRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $hasOther = in_array('other', (array) $this->input('management_participants'), true);

        return [
            'review_source' => 'nullable|string|max:64',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
            'location' => 'required|integer|exists:management_locations,id',
            'agenda_type' => 'required|array|min:1',
            'agenda_type.*' => 'required|string|distinct|exists:management_agenda_types,name',
            'agenda' => 'required|integer|exists:management_agenda_points,id',
            'participants' => 'required|array|min:1',
            'participants.*' => 'required|integer|distinct|exists:users,id,approved,1',
            'management_participants' => 'required|array|min:1',
            'management_participants.*' => ['required', 'distinct', function ($attribute, $value, $fail) {
                if ($value !== 'other' && (!is_scalar($value) || !ctype_digit((string) $value)
                    || !\App\User::whereKey($value)->where('approved', 1)->exists())) {
                    $fail('Choose an approved management participant.');
                }
            }],
            'management_participants_oth' => [Rule::requiredIf($hasOther), 'nullable', 'string', 'max:255'],
            'management_participants_oth_email' => [Rule::requiredIf($hasOther), 'nullable', 'email', 'max:255'],
        ];
    }
}
