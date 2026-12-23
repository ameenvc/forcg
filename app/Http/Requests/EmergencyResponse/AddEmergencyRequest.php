<?php

namespace App\Http\Requests\EmergencyResponse;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddEmergencyRequest extends FormRequest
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
    public function rules()
    {
        return [
            'department' => 'required|exists:departments,id',
            'schedule_all' => 'nullable|boolean',
            'location' => 'nullable|exists:locations,id',
            'situation_name' => [Rule::requiredIf(!$this->boolean('schedule_all'))],
            'description' => [Rule::requiredIf(!$this->boolean('schedule_all'))],
            'frequency' => 'required|in:Monthly,Quartely,Half-Yearly,Yearly',
            'drill_team' => 'required|array|min:1',
            'drill_team.*' => 'required|distinct',
            'next_drill' => 'required|date_format:Y-m-d',
        ];
    }
	public function messages()
    {
        return [
                'department.required' => 'Please select Department',
                'situation_name.required' => 'Enter an emergency scenario.',
                'description.required' => 'Describe the emergency scenario.',
                'frequency.required' => 'Please select Frequency',
                'drill_team.required' => 'Please select Drill Team',
                'next_drill.required' => 'Please choose next drill date',
               ];
    }

}
