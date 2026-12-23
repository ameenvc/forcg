<?php

namespace App\Helpers\Calibration;

use App\Models\CalibrationField;
use Illuminate\Support\Facades\Log;

class CalibrationFormConfigurationHelper
{
    private const DEFAULT_LABEL_UPDATES = [
        'Holder' => ['Instrument holder/location', 'Custodian or location'],
        'Capacity' => ['Instrument capacity/range', 'Measuring range'],
        'Agency' => ['Calibration agency', 'Calibration provider'],
    ];

    private static function displayLabel(string $field, string $label): string
    {
        $update = self::DEFAULT_LABEL_UPDATES[$field] ?? null;

        return $update && strcasecmp(trim($label), $update[0]) === 0 ? $update[1] : $label;
    }

    public static function displayFields(?array $fields): ?array
    {
        foreach (array_keys(self::DEFAULT_LABEL_UPDATES) as $field) {
            foreach (['field_display_label', 'default_display_label'] as $key) {
                if (isset($fields[$field][$key])) {
                    $fields[$field][$key] = self::displayLabel($field, $fields[$field][$key]);
                }
            }
        }

        return $fields;
    }

    public static function savedOrder($json): array
    {
        $order = json_decode((string) $json, true);

        return is_array($order) ? array_values(array_filter($order, function ($position) {
            return is_int($position) || (is_string($position) && trim($position) !== '');
        })) : [];
    }

    public static function fieldsForRecord($json, bool $historical = true): array
    {
        $saved = is_array($json) ? $json : json_decode((string) $json, true);
        $fields = [];
        foreach (require database_path('data/calibrationFields.php') as $field) {
            $name = $field['field_name'];
            $override = $saved[$name] ?? null;
            // Older records allowed incomplete details to be edited.
            if ($historical) {
                $field['field_is_mandatory'] = $name === 'Instrument_no';
            }
            foreach ($field['meta'] ?? [] as $meta) {
                $field[$meta['meta_key']] = $meta['meta_value'];
            }
            unset($field['meta']);
            $fields[$name] = is_array($override) ? array_replace($field, $override) : $field;
        }

        return self::displayFields($fields);
    }

    public static function getTag($fieldRules, $customFields, $key, $defaultDisplayLabel)
    {
        $fieldRuleLabel = self::displayLabel($key, $defaultDisplayLabel);
        if (isset($fieldRules[$key]['field_display_label'])) {
            $fieldRuleLabel = self::displayLabel($key, trim($fieldRules[$key]['field_display_label']));
        }
        return $tag = $fieldRuleLabel != ($customFields[$key]['field_display_label'] ?? $defaultDisplayLabel) ? $fieldRuleLabel : '';
    }

    public static function getCalibrationFields($key = 'field_name') {
        $configured = CalibrationField::get()
            ->map(function ($calibrationField) {
                $calibrationFieldArray = $calibrationField->toArray();
                $metaArray = $calibrationField->calibrationFieldMetas
                    ->pluck('meta_value', 'meta_key')
                    ->toArray();
                unset($calibrationFieldArray['calibration_field_metas']);
                return array_merge($calibrationFieldArray, $metaArray);
            })->keyBy($key)->toArray();

        return array_replace($configured, self::fieldsForRecord($configured, false));
    }

    public static function getCalibrationConfigurationPostMethodRules($type, $data, $edit = 0, $id = null) {
        $decoded = json_decode((string) $data, true);
        $fields = is_array($decoded) ? self::displayFields(array_filter($decoded, 'is_array')) : [];
        $rules = [];
        $messages = [];

        foreach ($fields as $fieldName => $field) {
            $inputName = self::getInputName($type, $fieldName, $edit);
            if ($inputName && ($field['enable_field'] ?? true)) {
                $label = $field['field_display_label'] ?? $fieldName;

                $rule = [];

                // required rule
                if (($field['field_is_mandatory'] ?? false)) {
                    $rule[] = 'required';
                    $messages[$inputName.'.required'] = $label.' is required.';
                } else {
                    $rule[] = 'nullable';
                }
                switch ($field['field_type'] ?? 'text') {
                    case 'text':
                        $rule[] = 'string';
                        $messages[$inputName.'.string'] = $label.' must be text.';
                        break;

                    case 'textarea':
                        $rule[] = 'string';
                        $messages[$inputName.'.string'] = $label.' must be text.';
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
                        $messages[$inputName.'.date'] = $label.' must be a date.';
                        break;
                }
                if (isset($field['field_is_unique']) &&  $field['field_is_unique']) {
                    if ($edit) {
                        $rule[] = 'unique:calibration_instruments,'.$fieldName.','.$id;
                    } else {
                        $rule[] = 'unique:calibration_instruments,'.$fieldName;
                    }
                    $messages[$inputName.'.unique'] = 'The '.$label.' has already been taken.';
                }
                $rules[$inputName] = $rule;
            }
        }
        return [
            'rules' => $rules,
            'messages' => $messages
        ];
    }

    private static function getInputName($type, $fieldName, $edit) {
        $data = [
            'Instrument_no' => [
                'external' => 'instno_ext',
                'internal' => 'instno_int',
                'edit' => 'Instrument_no'
            ],
            'Instru_Manufacturer' => [
                'external' => 'instmanu_ext',
                'internal' => 'instmanu_int',
                'edit' => 'inst_manf'
            ],
            'Instrument_desc' => [
                'external' => 'instdesc_ext',
                'internal' => 'instdesc_int',
                'edit' => 'desc'
            ],
            'Holder' => [
                'external' => 'insttholder_ext',
                'internal' => 'insttholder_int',
                'edit' => 'holder'
            ],
            'Capacity' => [
                'external' => 'instcapacity_ext',
                'internal' => 'instcapacity_int',
                'edit' => 'capacity'
            ],
            'Agency' => [
                'external' => 'instagency_ext',
                'internal' => '',
                'edit' => $type == 'external' ? 'agency' : ''
            ],
            'Calib_procedure' => [
                'external' => 'procedure_ext',
                'internal' => 'procedure_int',
                'edit' => 'calib_procedure'
            ],
        ];

        return $data[$fieldName][$edit ? 'edit' : $type] ?? null;
    }
}
