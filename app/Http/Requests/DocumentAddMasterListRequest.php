<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\ModenaDisable;

class DocumentAddMasterListRequest extends FormRequest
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
            'department'=>'required|integer|exists:departments,id',
            'type'=>'required|integer|exists:doctypes,id',
            'docu'=>'required|array|min:1|max:100',
            'docu.*.docname'=>'required|string|max:255',
            'docu.*.docnumber'=>'required|string|max:255',
            'docu.*.level'=>'required|integer|min:0',
            'docu.*.revnumber'=>'required|integer|min:0',
            'docu.*.revdate'=>'required|date',
            'docu.*.effective_date' => 'nullable|date_format:Y-m-d',
            'docu.*.issued_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,png,jpg,jpeg|max:20480',
        ];
    }
     /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return \Illuminate\Http\JsonResponse
     */
    public function withValidator($validator)
    {
        if ($validator->fails()) {
            $models = ModenaDisable::First();
            return redirect()->back()->withErrors($validator->errors())->withInput()->with('model', $models);
        }
    }
}
