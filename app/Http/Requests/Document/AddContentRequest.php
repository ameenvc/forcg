<?php

namespace App\Http\Requests\Document;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class AddContentRequest extends FormRequest
{
    use ValidatesSectionRows;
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
            'document_id' => [
                'required',
                'integer',
                Rule::exists('governance_hubs', 'id')->where(function ($query) {
                    return $query->where('id', $this->input('document_id'));
                }),
            ],
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('governance_hub_document_contents', 'title')
                    ->where(function ($query) {
                    return $query->where('document_id', $this->input('document_id'))
                                 ->where('is_deleted',false);
                }),
            ],
            
            'type' => ['required', 'string','max:255'],
            'responsibility' => ['required', 'array','min:1','max:30'],
            'responsibility.*'=>['nullable','string','max:255'],
            'rich_text' => ['required', 'array','min:1','max:30'],
            'rich_text.*'=>['required','string','max:2000000'],
            'after_save'=>['nullable','in:continue,view'],
        ];
        
    }
    public function messages()
    {
        return [
            'rich_text.*.required'=>'Each instruction must contain text, an image or supported media.',
            'rich_text.max'=>'A section can contain up to 30 instructions.',
            'responsibility.*.max'=>'A responsible role may contain up to 255 characters.',
            'rich_text.required' => 'The content should not be empty',
            'title.required' => 'The title should not be empty',
            'type.required' => 'The document type should not be empty',
            'title.unique' => 'A section with this title already exists in this procedure.',

        ];
    }
}
