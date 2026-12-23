<?php

namespace App\Http\Requests\Document;

use App\Services\DocumentSectionEditor;
trait ValidatesSectionRows
{
    protected function prepareForValidation()
    {
        $cleaner = app(DocumentSectionEditor::class);
        $values = [];
        if (is_string($this->input('title'))) {
            $values['title'] = trim($this->input('title'));
        }
        foreach (['responsibility', 'rich_text'] as $field) {
            if (is_array($this->input($field))) {
                $values[$field] = array_values($this->input($field));
                if ($field === 'rich_text') {
                    foreach ($values[$field] as &$html) {
                        if (is_string($html) && strlen($html) <= DocumentSectionEditor::MAX_HTML) {
                            $html = $cleaner->clean($html);
                        }
                    }
                }
            }
        }
        $this->merge($values);
    }
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any()) {
                return;
            }
            $texts = $this->input('rich_text', []);
            $roles = $this->input('responsibility', []);
            if (count($texts) !== count($roles)) {
                $validator->errors()->add('responsibility', 'Each instruction must have a matching responsibility field.');
            }
            $size = 0;
            foreach ($texts as $i => $html) {
                $size += strlen($html);
                if (strlen($html) > DocumentSectionEditor::MAX_HTML) {
                    $validator->errors()->add('rich_text.' . $i, 'Instruction ' . ($i + 1) . ' is too large. Split it into smaller sections.');
                    continue;
                }
                if (!app(DocumentSectionEditor::class)->meaningful($html)) {
                    $validator->errors()->add('rich_text.' . $i, 'Instruction ' . ($i + 1) . ' must contain text, an image or supported media.');
                }
            }
            if ($size > 8000000) {
                $validator->errors()->add('rich_text', 'This section is too large. Split it into smaller sections.');
            }
        });
    }
}
