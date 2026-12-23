<?php

namespace App\Http\Requests\Document;

use Illuminate\Foundation\Http\FormRequest;
use App\ModenaDisable;

class AddDraftReviewApproveRequest extends FormRequest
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
            'draft_id'=>'required|integer|exists:governance_hub_drafts,id',
            'reviewer_value'=>'required|array|min:1|max:50',
            'reviewer_value.*'=>'required|email|distinct|exists:users,email',
            'approver_value'=>'required|email|exists:users,email',
            'allow_author_review'=>'nullable|boolean',
            'author_review_reason'=>'nullable|string|max:2000',
        ];
    }
	public function messages()
    {
        return [
		        'reviewer_value.required' => 'Please select Reviewers',
		        'approver_value.required' => 'Please select Approvers',
               ];
    }
	
	 public function withValidator($validator)
    {
        $validator->after(function($validator){
            $draft=\App\GovernanceHubDraft::find($this->input('draft_id'));if(!$draft)return;
            $access=app(\App\Services\DocumentWorkspace::class);$hasPolicy=$this->has('allow_author_review');
            if($hasPolicy&&!$access->canControl($this->user())){$validator->errors()->add('allow_author_review','Only a document controller can authorize author review or approval.');return;}
            $allowed=$hasPolicy?(bool)$this->input('allow_author_review'):$access->authorReviewAllowed($draft);
            if($hasPolicy&&$allowed&&trim((string)$this->input('author_review_reason'))==='')$validator->errors()->add('author_review_reason','Record the reason for allowing author review or approval.');
            if($hasPolicy&&$allowed&&!\Illuminate\Support\Facades\Schema::hasColumn('governance_generations','author_review_allowed'))$validator->errors()->add('allow_author_review','Apply the latest workflow database migration before authorizing an exception.');
            $generated=\Illuminate\Support\Facades\Schema::hasTable('governance_generations')&&\Illuminate\Support\Facades\DB::table('governance_generations')->where('draft_id',$draft->id)->exists();
            if($generated&&!$allowed&&(in_array($draft->drafted_by,(array)$this->input('reviewer_value'),true)||$draft->drafted_by===$this->input('approver_value')))$validator->errors()->add('reviewer_value','Choose someone other than the author, or have a document controller authorize an exception with a reason.');
        });
    }
}
