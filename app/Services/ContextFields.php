<?php

namespace App\Services;

use App\Changecategory;
use App\ContextCrsSeverity;
use App\Departments;
use App\Party;
use App\Priority;
use App\Purpose;
use App\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ContextFields
{
    public const SIGNIFICANCE = ['High' => 'High', 'Medium' => 'Medium', 'Low' => 'Low'];

    public function issue(bool $singleType = false): array
    {
        $types = $this->partyTypes();

        return [
            'Issue details' => [
                'title' => $this->field('Title', 'text', 'nullable|string|max:1000'),
                'type' => $singleType
                    ? $this->field('Type', 'select', 'nullable', $types)
                    : $this->field('Type', 'multi', 'nullable|array', $types),
                'bias' => $this->field('Bias', 'select', 'required', ['Negative' => 'Negative', 'Positive' => 'Positive']),
                'significance' => $this->field('Significance', 'select', 'nullable', self::SIGNIFICANCE),
                'purpose' => $this->field('Purpose', 'multi', 'required|array|min:1', Purpose::orderBy('name')->pluck('name', 'name')->all()),
                'issue' => $this->field('Issue', 'textarea', 'nullable|string|max:2000'),
            ],
            'Monitoring and ownership' => [
                'monitoring' => $this->field('Monitoring methodology', 'textarea', 'nullable|string|max:1000'),
                'accountability' => $this->field('Accountability', 'text', 'nullable|string|max:500'),
            ] + $this->reviewDate('context_issues'),
        ];
    }

    public function addIssueGuidance(): array
    {
        return [
            'title' => ['placeholder' => 'Enter a short issue name'],
            'issue' => ['placeholder' => 'Describe what is happening, what it affects, and why it matters to the organisation.'],
            'monitoring' => ['placeholder' => 'Describe what you will track, how often you will check it, and where the evidence comes from.'],
            'accountability' => ['placeholder' => 'Enter the person, role, or team responsible for following up on this issue.'],
            'purpose' => ['hint' => 'Select the management system areas affected by this issue, such as Quality. You can select more than one.'],
            'risk_ids' => ['hint' => 'Select existing risks that this issue contributes to or affects. You can select more than one.'],
            'opportunity_ids' => ['hint' => 'Select existing opportunities that relate to this issue. You can select more than one.'],
            'type' => ['options' => [
                'internal' => 'Arises from within the organisation, such as staffing or processes.',
                'external' => 'Arises outside the organisation, such as supplier changes or new regulations.',
                'customer' => 'Relates to customer needs, feedback, or expectations.',
                'supplier' => 'Relates to supplier performance, availability, or delivery.',
            ]],
            'bias' => ['options' => [
                'positive' => 'Helps the organisation achieve an objective.',
                'negative' => 'Makes an objective harder to achieve or sustain.',
            ]],
            'significance' => ['chipCards' => true],
        ];
    }

    public function party(): array
    {
        return ['Interested party' => [
            'intr_party' => $this->field('Interested party', 'text', 'required|string|max:500'),
            'type' => $this->field('Party type', 'select', 'required', $this->partyTypes()),
            'purpose' => $this->field('Purpose', 'textarea', 'required|string|max:1000'),
        ]];
    }

    public function requirement(): array
    {
        return [
            'reqip' => $this->field('Requirement', 'textarea', 'nullable|string|max:2000'),
            'monitoring' => $this->field('Monitoring methodology', 'textarea', 'nullable|string|max:1000'),
            'accountability' => $this->field('Accountability', 'text', 'nullable|string|max:500'),
        ] + (Schema::hasColumn('context_partiesreqs', 'applicability') ? [
            'source_reference' => $this->field('Source or reference', 'text', 'nullable|string|max:500'),
            'applicability' => $this->field('Applicability', 'select', 'nullable', ['Applicable' => 'Applicable', 'Not applicable' => 'Not applicable', 'To assess' => 'To assess']),
            'applicability_reason' => $this->field('Applicability rationale', 'textarea', 'nullable|string|max:2000'),
        ] : []) + $this->reviewDate('context_partiesreqs');
    }

    private function reviewDate(string $table): array
    {
        return Schema::hasColumn($table, 'next_review_on') ? [
            'next_review_on' => $this->field('Next review date', 'date', 'nullable|date_format:Y-m-d'),
        ] : [];
    }

    public function review(): array
    {
        return ['Review outcome' => [
            'outcome' => $this->field('Outcome', 'select', 'required', ContextReview::OUTCOMES),
            'note' => $this->field('Evidence and follow-up', 'textarea', 'required|string|max:2000'),
            'next_review_on' => $this->field('Next review date', 'date', 'required|date_format:Y-m-d|after:today'),
        ]];
    }

    public function change(string $mode, $record = null): array
    {
        $access = app(ContextAccess::class);
        $departments = Departments::where(function ($query) use ($record) {
            $query->where('is_active', true);
            if ($record && is_numeric($record->department)) {
                $query->orWhere('id', $record->department);
            }
        })->orderBy('departmentname')->pluck('departmentname', 'id')->all();

        $classification = [];
        if (in_array($mode, ['create', 'edit'], true)) {
            $classification['title'] = $this->field('Title', 'text', 'nullable|string|max:255');
        }
        if (in_array($mode, ['create', 'edit'], true) || ($mode === 'review' && $record->correctiveDetails)) {
            $classification['category'] = $this->field('Change category', 'multi', 'required|array|min:1', Changecategory::orderBy('category')->pluck('category', 'id')->all());
        }
        $classification += [
            'department' => $this->field('Department', 'select', 'required', $departments),
            'priority' => $this->field('Priority', 'select', 'required', Priority::orderBy('name')->pluck('name', 'id')->all()),
        ];
        if (in_array($mode, ['create', 'edit'], true)) {
            $classification['severity'] = $this->field('Severity', 'select', 'required', ContextCrsSeverity::orderBy('name')->pluck('name', 'id')->all());
        }

        $sections = [
            'Classification' => $classification,
            'Change details' => [
                'scope' => $this->field('Scope', 'textarea', 'required|string|max:1000', [], 'Describe the boundaries of the proposed change.'),
                'reason' => $this->field('Reason', 'textarea', 'nullable|string|max:1000'),
                'benefits' => $this->field('Benefits', 'textarea', 'nullable|string|max:1000'),
                'impacts' => $this->field('Impacts', 'textarea', 'nullable|string|max:1000'),
                'risk_identified' => $this->field('Risk identified', 'textarea', 'nullable|string|max:1000'),
                'changing_product' => $this->field('Changing product or service', 'text', 'nullable|string|max:255'),
            ],
        ];

        if (in_array($mode, ['create', 'edit'], true)) {
            $sections['Assignment']['rev_authority'] = $this->field('Review authority', 'select', 'required', $access->assignments('reviewer')->pluck('name', 'id')->all());
        }
        if ($mode !== 'approve') {
            $sections['Assignment']['appr_authority'] = $this->field('Approval authority', 'select', 'required', $access->assignments('approver')->pluck('name', 'id')->all(), 'Select a different person from the reviewer and initiator.');
        }
        if (in_array($mode, ['review', 'approve'], true)) {
            $approval = $mode === 'approve';
            $prefix = $approval ? 'higher' : '';
            $sections[$approval ? 'Approval decision' : 'Review decision'] = [
                'question' => $this->field('Decision', 'select', 'required', [2 => $approval ? 'Approve' : 'Accept review', 1 => 'Reject and request improvement']),
                $prefix.'remarks' => $this->field('Remarks', 'textarea', 'nullable|string|max:1000'),
                $prefix.'proposal' => $this->field('Proposal', 'textarea', 'nullable|string|max:1000'),
            ];
        }
        if ($mode === 'create' || $mode === 'edit') {
            $sections['Supporting evidence']['file'] = $this->field('Supporting attachment', 'file', 'nullable|file|max:20480|mimes:jpeg,png,jpg,gif,svg,xlsx,xls,pdf', [], 'Images, PDF, or Excel. Maximum 20 MB.');
        }

        if ($mode === 'edit') {
            foreach ($sections as &$section) {
                foreach ($section as &$field) {
                    if ($field['required']) {
                        $field['required'] = false;
                        $field['rules'] = preg_replace('/^required\b/', 'nullable', $field['rules']);
                    }
                }
                unset($field);
            }
            unset($section);
        }

        return $sections;
    }

    public function retainSelections(array $sections, array $values, ?array $only = null): array
    {
        foreach ($sections as &$fields) {
            foreach ($fields as $key => &$field) {
                if (($only !== null && !in_array($key, $only, true)) || !in_array($field['type'], ['select', 'multi'], true)) {
                    continue;
                }
                $selected = $field['type'] === 'multi'
                    ? array_map('trim', explode(',', (string) ($values[$key] ?? '')))
                    : [trim((string) ($values[$key] ?? ''))];
                foreach ($selected as $value) {
                    if ($value !== '' && !array_key_exists($value, $field['options'])) {
                        $field['options'][$value] = $value.' (saved)';
                    }
                }
            }
            unset($field);
        }
        unset($fields);

        return $sections;
    }

    public function followUp(): array
    {
        return ['Follow-up' => [
            'action_status' => $this->field('Action progress', 'select', 'required', [
                'Partially Completed-50%' => 'Partially completed (50%)',
                'Progress-25%' => 'In progress (25%)',
                'Not Started-0%' => 'Not started (0%)',
            ]),
            'description' => $this->field('Further action required', 'textarea', 'required|string|max:1000'),
        ]];
    }

    public function linked(string $kind): array
    {
        $fields = [
            'activity' => $this->field('Activity', 'text', 'required|string|max:255'),
            'location' => $this->field('Location', 'text', 'required|string|max:255'),
        ];
        if ($kind === 'ohs') {
            $fields += [
                'type' => $this->field('Type of risk', 'select', 'required', $this->options(['Hazard Based Risk', 'Other Risk'])),
                'legal' => $this->field('Related legal requirement', 'text', 'nullable|string|max:500'),
                'team' => $this->field('Risk assessment team', 'text', 'nullable|string|max:500'),
            ];
        } else {
            $fields['team'] = $this->field('Assessment team', 'multi', 'nullable|array', User::where('approved', true)->orderBy('name')->pluck('name', 'name')->all());
        }

        return ['Activity details' => $fields];
    }

    public function linkedRows(string $kind): array
    {
        if ($kind === 'ohs') {
            $ratingOptions = $this->options([1, 2, 3, 4]);
            return [
                'R_NR_EM' => $this->field('Activity condition', 'select', 'required', $this->options(['Routine', 'Non Routine', 'Emergency'])),
                'hazards' => $this->field('Hazards', 'textarea', 'nullable|string|max:2000'),
                'affect' => $this->field('Who or what is affected', 'textarea', 'nullable|string|max:2000'),
                'control' => $this->field('Existing risk controls', 'textarea', 'nullable|string|max:2000'),
                'OrS' => $this->field('Original severity', 'select', 'required', $ratingOptions),
                'OrL' => $this->field('Original likelihood', 'select', 'required', $ratingOptions),
                'additional' => $this->field('Additional control measures', 'textarea', 'nullable|string|max:2000'),
                'RS' => $this->field('Residual severity', 'select', 'required', $ratingOptions),
                'RL' => $this->field('Residual likelihood', 'select', 'required', $ratingOptions),
                'monitor' => $this->field('Monitoring', 'text', 'nullable|string|max:500'),
            ];
        }

        return [
            'enviaspects' => $this->field('Environmental aspect', 'text', 'required|string|max:255'),
            'ER' => $this->field('Emergency condition', 'select', 'required', $this->options(['Emergency', 'Non Emergency'])),
            'potential' => $this->field('Potential environmental impact', 'select', 'required', $this->options(['Resource Depletion', 'Air Pollution', 'Water Pollution', 'Noise and Vibrational Effect', 'Land Contamination', 'Ozone Depletion'])),
            'A' => $this->field('Occurrence probability (A)', 'select', 'required', $this->options(['0.1', 1, 2, 3, 4])),
            'B' => $this->field('Nature of consequence (B)', 'select', 'required', $this->options(['0.1', 1, 3, 5, 10])),
            'C' => $this->field('Legal or regulatory requirement (C)', 'select', 'required', $this->options([1, 2])),
            'D' => $this->field('Quantity (D)', 'select', 'required', $this->options([1, 2, 3, 4, 5])),
            'E' => $this->field('Control measure (E)', 'select', 'required', $this->options([1, 2, 3])),
        ];
    }

    public function field(string $label, string $type, string $rules, array $options = [], string $hint = ''): array
    {
        $required = strpos($rules, 'required') === 0;

        $exampleKey = $label === 'Purpose' && $type === 'multi' ? 'Purpose (selection)' : $label;
        $examples = config('context_field_examples.'.$exampleKey, []);

        return compact('label', 'type', 'options', 'required', 'rules', 'hint', 'examples');
    }

    public function rules(array $sections, string $prefix = ''): array
    {
        $rules = [];
        $labels = [];
        foreach ($sections as $fields) {
            foreach ($fields as $key => $field) {
                $name = $prefix.$key;
                $rules[$name] = explode('|', $field['rules']);
                $labels[$name] = strtolower($field['label']);
                if ($key === 'applicability_reason') {
                    $rules[$name][] = 'required_if:'.$prefix.'applicability,Not applicable';
                }
                if ($field['type'] === 'select') {
                    $rules[$name][] = 'string';
                    $rules[$name][] = Rule::in(array_keys($field['options']));
                }
                if ($field['type'] === 'multi') {
                    $rules[$name.'.*'] = ['required', 'string', Rule::in(array_keys($field['options']))];
                    $labels[$name.'.*'] = strtolower($field['label']);
                }
            }
        }

        return [$rules, $labels];
    }

    private function partyTypes(): array
    {
        return Party::orderBy('type')->pluck('type', 'type')->all();
    }

    private function options(array $values): array
    {
        return array_combine($values, $values);
    }
}
