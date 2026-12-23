<?php

namespace App\Services;

use App\CustomField;
use App\Helpers\Calibration\CalibrationFormConfigurationHelper;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CalibrationImportFields
{
    private const STANDARD = [
        'Instrument_no' => ['Instrument number', 'text', true],
        'Instrument_desc' => ['Instrument description', 'textarea', true],
        'Department' => ['Department', 'department', true],
        'Type' => ['Calibration method', 'select', true],
        'Frequency' => ['Calibration frequency', 'text', true],
        'Holder' => ['Custodian or location', 'text', false],
        'Capacity' => ['Measuring range', 'text', false],
        'standard_edition' => ['Standard edition', 'text', false],
        'acceptance_criteria' => ['Acceptance criteria', 'textarea', false],
        'Agency' => ['Calibration provider', 'text', false],
        'Calib_procedure' => ['Calibration procedure', 'textarea', false],
        'date_of_first_use' => ['Date of first use', 'date', false],
        'dateofcal' => ['Calibration date', 'date', false],
        'Duedate' => ['Next calibration due date', 'date', false],
        'Instru_Manufacturer' => ['Instrument manufacturer', 'text', false],
        'least_count' => ['Least count', 'text', false],
    ];

    public function current(): array
    {
        $configured = Schema::hasTable('calibration_fields') && Schema::hasTable('calibration_field_metas')
            ? CalibrationFormConfigurationHelper::getCalibrationFields() : [];
        $fields = [];
        foreach (self::STANDARD as $key => [$label, $type, $required]) {
            $rules = $configured[$key] ?? [];
            if (!($rules['enable_field'] ?? true) && $key !== 'Instrument_no') continue;
            $display = trim((string) ($rules['field_display_label'] ?? '')) ?: $label;
            $fields[$key] = [
                'label' => $display, 'type' => $rules['field_type'] ?? $type,
                'required' => $key !== 'Duedate' && ($key === 'Instrument_no' || ($rules['field_is_mandatory'] ?? $required)),
                'method' => $key === 'Agency' ? 'external' : null,
                'options' => $key === 'Type' ? ['internal' => 'Internal', 'external' => 'External'] : [],
                'legacy' => !$rules || strcasecmp($display, $rules['default_display_label'] ?? $label) === 0,
            ];
        }
        if (Schema::hasTable('custom_fields')) {
            $custom = CustomField::where('module_name', 'calibration')->whereIn('sub_module', ['internal', 'external'])
                ->where('deleted', false)->orderBy('id')->get();
            if (Schema::hasTable('dropdown_options')) {
                $custom->load(['dropdownOption' => fn ($query) => $query->where('is_deleted', false)->orderBy('id')]);
            }
            foreach ($custom as $field) {
                $fields['custom:'.$field->id] = [
                    'label' => $field->field_name, 'type' => $field->field_type, 'required' => (bool) $field->mandatory,
                    'method' => $field->sub_module, 'storage' => Str::slug($field->field_name, '_'),
                    'options' => $field->relationLoaded('dropdownOption') ? $field->dropdownOption->pluck('option', 'id')->all() : [],
                ];
            }
        }

        $counts = array_count_values(array_map(fn ($field) => $this->heading($field['label']), $fields));
        foreach ($fields as $key => &$field) {
            if ($counts[$this->heading($field['label'])] > 1) {
                $field['label'] .= isset($field['storage']) ? ' ('.ucfirst($field['method']).' '.$key.')' : ' ('.$key.')';
            }
            $field['hint'] = $key === 'Duedate' ? 'Calculated from the calibration date and frequency' : $this->hint($field);
        }
        unset($field);

        return ['fields' => $fields, 'standardRules' => $configured, 'configured' => (bool) $configured || isset($custom) && $custom->isNotEmpty()];
    }

    public function heading(string $value): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($value)) ?? '');
    }

    private function hint(array $field): string
    {
        switch ($field['type']) {
            case 'department': return 'Active department name or code';
            case 'date': return 'DD-MMM-YYYY (10-Oct-2026) or an Excel date';
            case 'datetime-local': return 'DD-MMM-YYYY HH:MM (10-Oct-2026 14:30)';
            case 'time': return 'HH:MM in 24-hour time';
            case 'month': return 'YYYY-MM';
            case 'week': return 'YYYY-Www (2026-W42)';
            case 'number': return 'Number';
            case 'email': return 'Email address';
            case 'select':
            case 'radio':
                return $field['options'] ? 'Choose one: '.implode(', ', $field['options']) : 'No configured choices';
            case 'checkbox':
            case 'multiselect':
                return $field['options'] ? 'Separate choices with semicolons: '.implode(', ', $field['options']) : 'No configured choices';
            case 'file':
            case 'file_multiple':
                return 'Attachments are uploaded on the instrument form';
            default: return 'Text';
        }
    }
}
