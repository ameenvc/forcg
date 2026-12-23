<?php


namespace App\Helpers\Complaint;
use App\Models\ComplaintTemplate;
use App\Models\ComplaintTemplateSectionField;
use Illuminate\Support\Str;

class ComplaintFormConfigurationHelper
{
    public static function getComplaintTemplateSectionsFields() {
        $complaintTemplateSectionFields = ComplaintTemplateSectionField::whereHas('complaintTemplateSection.complaintTemplate', function ($query) {
            $query->where('is_active', 1);
        })->get();

        return $complaintTemplateSectionFields->keyBy('field_name')->toArray();
    }

    public static function getActiveComplaintTemplate() {
        return $activeComplaintTemplate = ComplaintTemplate::where('is_active', 1)->first();
    }

    public static function getSourceOfIssue($templateId) {
        $data = ComplaintTemplateSectionField::whereHas('complaintTemplateSection.complaintTemplate', function($query)use($templateId) {
                $query->where('id', $templateId);
            })->where('field_name', 'source_of_issue')->first();
        if ($data) {
            return $data;
        }
        return null;
    }

    public static function getSourceOfIssueDisplayLabel() {
        $activeTemplate = self::getActiveComplaintTemplate();
        if ($activeTemplate && $activeTemplate->id == 2) {
            $data = ComplaintTemplateSectionField::whereHas('complaintTemplateSection.complaintTemplate', function($query) {
                $query->where('is_active', 1);
            })->where('field_name', 'source_of_issue')->first();
            if ($data) {
                return $data->field_display_label;
            }
        }
        return null;
    }

    public static function savedFields($json): array
    {
        $fields = json_decode((string) $json, true);
        return is_array($fields) ? array_filter($fields, 'is_array') : [];
    }

    public static function getComplaintConfigurationPostMethodRules($data) {
        $fields = self::savedFields($data);
        $rules = [];
        $messages = [];

        foreach ($fields as $fieldName => $field) {
            if (!empty($field['enable_field']) && ($field['field_name'] ?? $fieldName) !== 'source_of_issue') {
                $inputName = $fieldName; // optional if you change input names
                $label = $field['field_display_label'] ?? $fieldName;

                $rule = [];

                // required rule
                if (!empty($field['field_is_mandatory'])) {
                    $rule[] = 'required';
                    $messages[$inputName.'.required'] = $label.' is required.';
                } else {
                    $rule[] = 'nullable';
                }

                if (!empty($field['is_multiple'])) {
                    $ruleParent = $rule;
                    $ruleChild = $rule;
                    $ruleParent[] = 'array';
                    $rules[$inputName] = $ruleParent;

                    switch ($field['field_type'] ?? 'text') {
                        case 'text':
                            $ruleChild[] = 'string';
                            $messages[$inputName.'.*.string'] = $label.' must be a valid text.';
                            break;

                        case 'number':
                            $ruleChild[] = 'numeric';
                            $messages[$inputName.'.*.numeric'] = $label.' must be a number.';
                            break;

                        case 'email':
                            $ruleChild[] = 'email';
                            $messages[$inputName.'.*.email'] = $label.' must be a valid email.';
                            break;

                        case 'date':
                            $ruleChild[] = 'date';
                            $messages[$inputName.'.*.date'] = $label.' must be a valid date.';
                            break;
                    }
                    $rules[$inputName.'.*'] = $ruleChild;

                } else {
                    // type rule
                    switch ($field['field_type'] ?? 'text') {
                        case 'text':
                            $rule[] = 'string';
                            $messages[$inputName.'.string'] = $label.' must be a valid text.';
                            break;

                        case 'number':
                            $rule[] = 'numeric';
                            $messages[$inputName.'.numeric'] = $label.' must be a number.';
                            break;

                        case 'email':
                            $rule[] = 'email';
                            $messages[$inputName.'.email'] = $label.' must be a valid email.';
                            break;

                        case 'date':
                            $rule[] = 'date';
                            $messages[$inputName.'.date'] = $label.' must be a valid date.';
                           break;
                    }
                    $rules[$inputName] = $rule;
                }
            }
        }

        return [
            'rules' => $rules,
            'messages' => $messages
        ];
    }

    public static function getProductFields() {
        $data = ComplaintTemplateSectionField::whereHas('complaintTemplateSection.complaintTemplate', function ($query) {
            $query->where('id', 1);
        })->get();

        return $data->keyBy('field_name')->toArray();
    }

    public static function getProjectFields() {
        $data = ComplaintTemplateSectionField::whereHas('complaintTemplateSection.complaintTemplate', function ($query) {
            $query->where('id', 2);
        })->get();

        return $data->keyBy('field_name')->toArray();
    }
}
