<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\ModenaDisable;

class AddCrDocumentRequest extends FormRequest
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
            'doctype'=>'nullable|required_without:other|integer|exists:doctypes,id',
            'other'=>'nullable|string|max:255',
            'reason'=>'required|string|max:10000',
            'docu'=>'required|array|min:1|max:100',
            'docu.*.ndocname'=>'required|string|max:255',
            'docu.*.ndocnumber'=>'nullable|string|max:255',
            'documents'=>'nullable|array|max:20',
            'documents.*'=>'file|max:20480|mimes:pdf,doc,docx,xls,xlsx,csv,txt,png,jpg,jpeg',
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
