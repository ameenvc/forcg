<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class AjaxEvaluationRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'type' => 'nullable|in:product,service,project',
            'id' => 'required|integer|min:1',
            'qstn' => 'required|array|min:1',
            'qstn.*' => 'required|in:0.1,0.2,0.3,0.4,5,10,15',
            'questionnaire_version' => 'nullable|string|size:64',
            'question_ids' => 'nullable|array|min:1',
            'question_ids.*' => 'required|integer|min:1|distinct',
            'filled_by_name' => 'required_if:switch,1|nullable|string|max:255',
            'filled_by_position' => 'nullable|string|max:255',
            'question_comments' => 'nullable|array',
            'question_comments.*' => 'nullable|string|max:1000',
            'comment' => 'nullable|string|max:1000',
            'switch' => 'required|integer|in:0,1',
        ];
    }
}
