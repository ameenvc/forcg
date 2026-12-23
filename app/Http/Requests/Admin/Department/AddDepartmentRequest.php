<?php

namespace App\Http\Requests\Admin\Department;

use Illuminate\Foundation\Http\FormRequest;
use App\ModenaDisable;

class AddDepartmentRequest extends FormRequest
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
        $name = $this->input('department') === 'other' ? $this->input('department_other') : $this->input('department');
        $code = $this->input('depcode');
        $uniqueCode = \Illuminate\Validation\Rule::unique('departments', 'code');
        if (is_string($name) && is_string($code)) {
            $retired = app(\App\Services\DepartmentDirectory::class)->retiredIdentity($name, $code);
            if ($retired) $uniqueCode->ignore($retired->id);
        }

       return [
            'department' => 'required',
            'depcode' => ['required', 'string', $uniqueCode],
            'hod'=>'required | exists:users,id',
            'scope' => 'required',
        ];
    }

	public function messages()
    {
        return [
                'department.required' => 'Please Enter Department',
                'depcode.required' => 'Please Enter Department Code',
                'hod.required' => 'Please select HOD',
                'scope.required' => 'Please select Scope',
               ];
    }

	public function withValidator($validator)
    {
        if ($validator->fails()) {
            $models = ModenaDisable::First();
            return redirect()->back()->withErrors($validator->errors())->withInput()->with('model', $models);
        }

    }
}
