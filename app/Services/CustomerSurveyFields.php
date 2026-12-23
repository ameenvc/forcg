<?php

namespace App\Services;

use App\CustomField;
use App\ModuleBladePageDetail;
use App\Models\CustomerSurveyRegister;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerSurveyFields
{
    public function forPage(string $view, string $assignment)
    {
        if (!Schema::hasTable('module_blade_page_details') || !Schema::hasTable('custom_fields')) {
            return collect();
        }
        $page = ModuleBladePageDetail::where('module_name', 'customer_satisfaction')
            ->where('blade_path', 'preview.customer_satisfaction.'.$view)
            ->where('is_'.$assignment.'_page', true)->first();
        if (!$page) return collect();

        return CustomField::where('module_name', 'customer_satisfaction')->where('deleted', false)
            ->orderBy('id')->get()->filter(function (CustomField $field) use ($assignment, $page) {
                $pages = (array) json_decode($field->getAttribute($assignment.'_pages') ?? '[]', true);
                return in_array((int) $page->id, array_map('intval', $pages), true);
            })->load(['dropdownOption' => function ($query) {
                $query->where('is_deleted', false);
            }]);
    }

    public function invitation(Request $request, int $customer, ?string $type): ?CustomerSurveyRegister
    {
        $token = $request->validate(['invitation' => 'nullable|uuid'])['invitation'] ?? null;
        if (!$token) return null;
        return CustomerSurveyRegister::where('survey_register_uid', $token)->where('customer_id', $customer)
            ->where('survey_type', $type)->firstOrFail();
    }

    public function create(Request $request, int $customer, string $type, ?string $emails): CustomerSurveyRegister
    {
        $fields = $this->forPage('request_survey_modal', 'target');
        $rules = [];
        foreach ($fields as $field) {
            $key = 'custom_fields.'.$field->id;
            $options = Rule::in($field->dropdownOption->pluck('id')->all());
            $rule = $field->mandatory ? 'required' : 'nullable';
            switch ($field->field_type) {
                case 'checkbox':
                case 'multiselect':
                    $rules[$key] = [$rule, 'array'];
                    $rules[$key.'.*'] = [$options, 'distinct'];
                    break;
                case 'radio':
                case 'select':
                    $rules[$key] = [$rule, $options];
                    break;
                case 'file_multiple':
                    $rules[$key] = [$rule, 'array', 'max:10'];
                    $rules[$key.'.*'] = ['file', 'max:5120'];
                    break;
                case 'file':
                    $rules[$key] = [$rule, 'file', 'max:5120'];
                    break;
                default:
                    $formats = ['number' => 'numeric', 'email' => 'email', 'date' => 'date_format:Y-m-d',
                        'datetime-local' => 'date_format:Y-m-d\TH:i', 'time' => 'date_format:H:i',
                        'month' => 'date_format:Y-m', 'week' => 'regex:/^\d{4}-W(?:0[1-9]|[1-4]\d|5[0-3])$/'];
                    $rules[$key] = [$rule, $formats[$field->field_type] ?? 'string', $field->field_type === 'number' ? 'max:999999999999' : 'max:2000'];
            }
        }
        $values = $request->validate($rules, [], $fields->mapWithKeys(function ($field) {
            return ['custom_fields.'.$field->id => $field->field_name];
        })->all())['custom_fields'] ?? [];
        $actor = $request->user();
        $record = new CustomerSurveyRegister([
            'survey_register_uid' => (string) Str::uuid(),
            'user_id' => $actor->id,
            'customer_id' => $customer,
            'survey_type' => $type,
            'customer_emails' => $emails,
        ]);
        foreach ($fields as $field) {
            $value = $values[$field->id] ?? null;
            if ($value && in_array($field->field_type, ['file', 'file_multiple'], true)) {
                $value = collect(is_array($value) ? $value : [$value])->map(function ($file) {
                    $path = $file->store('customer-survey-attachments', 'local');
                    if (!$path) throw new \RuntimeException('The survey attachment could not be stored.');
                    return ['name' => $file->getClientOriginalName(), 'path' => $path];
                })->all();
            }
            $record->setAttribute(Str::slug($field->field_name, '_'), is_array($value) ? json_encode($value) : $value);
        }
        $record->save();
        return $record;
    }

    public function value(CustomField $field, ?CustomerSurveyRegister $invitation): ?string
    {
        if (!$invitation || $field->field_type === 'password') return null;
        $value = $invitation->getAttribute(Str::slug($field->field_name, '_'));
        if ($value === null || $value === '') return null;
        $decoded = json_decode((string) $value, true);
        if (in_array($field->field_type, ['checkbox', 'multiselect', 'radio', 'select'], true)) {
            return $field->dropdownOption->whereIn('id', is_array($decoded) ? $decoded : [$value])->pluck('option')->implode(', ');
        }
        return (string) $value;
    }
    public function attachments(CustomField $field, CustomerSurveyRegister $invitation): array
    {
        if (!in_array($field->field_type, ['file', 'file_multiple'], true)) return [];
        $value = $invitation->getAttribute(Str::slug($field->field_name, '_'));
        return (array) json_decode((string) $value, true);
    }

    public function download(CustomField $field, CustomerSurveyRegister $invitation, int $index)
    {
        $file = $this->attachments($field, $invitation)[$index] ?? null;
        abort_unless($file, 404);
        if (is_array($file)) {
            $path = $file['path'] ?? '';
            abort_unless(preg_match('#^customer-survey-attachments/[A-Za-z0-9_.-]+$#D', $path) && Storage::disk('local')->exists($path), 404);
            return Storage::disk('local')->download($path, basename($file['name']));
        }
        abort_unless(is_string($file) && basename($file) === $file, 404);
        $path = public_path('storage/customer_satisfaction/'.$file);
        abort_unless(is_file($path), 404);
        return response()->download($path, $file);
    }
}
