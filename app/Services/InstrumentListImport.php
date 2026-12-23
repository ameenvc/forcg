<?php

namespace App\Services;

use App\Calibration_instrument;
use App\Departments;
use App\Helpers\Calibration\CalibrationDate;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use DateTimeImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use ZipArchive;

class InstrumentListImport
{
    private const HEADINGS = [
        'Instrument_no' => ['instrument number', 'instrument no', 'instrument sl number', 'instrument sl no', 'instrument serial number', 'serial number', 'instrument id', 'tag number'],
        'Instrument_desc' => ['instrument description', 'instrument desc', 'description', 'instrument name'],
        'Department' => ['department', 'department name', 'department code'],
        'Holder' => ['holder', 'location', 'custodian', 'custodian or location', 'instrument holder location'],
        'Capacity' => ['capacity', 'measuring range', 'range', 'instrument capacity range'],
        'Type' => ['type', 'calibration method', 'calibration type', 'method'],
        'Frequency' => ['frequency', 'calibration frequency', 'interval'],
        'standard_edition' => ['standard edition'],
        'acceptance_criteria' => ['acceptance criteria'],
        'Agency' => ['agency', 'calibration provider', 'service provider'],
        'dateofcal' => ['dateofcal', 'date of calibration', 'calibration date', 'last calibration date'],
        'Duedate' => ['duedate', 'due date', 'next calibration due', 'next calibration due date', 'calibration due date'],
        'Instru_Manufacturer' => ['manufacturer', 'instrument manufacturer', 'instru manufacturer'],
        'least_count' => ['least count'],
    ];

    private const LIMIT = 10000;

    public function import(UploadedFile $file): int
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();
        try {
            if (in_array($extension, ['docx', 'xlsx'], true)) {
                $this->checkArchive($path);
            }
            $tables = $extension === 'docx' ? $this->wordTables($path) : $this->spreadsheetTables($path, $extension);
            $config = app(CalibrationImportFields::class)->current();
            $config['saveStandardRules'] = $config['standardRules'] && Schema::hasColumn('calibration_instruments', 'calibration_field_rules');
            $rows = $this->normalize($tables, $config, $extension);
        } catch (\InvalidArgumentException $error) {
            throw ValidationException::withMessages(['cal_details' => $error->getMessage()]);
        } catch (\RuntimeException | \PhpOffice\PhpSpreadsheet\Exception $error) {
            throw ValidationException::withMessages(['cal_details' => 'The file could not be read. Save a fresh copy and try again.']);
        }

        return DB::transaction(function () use ($rows, $config) {
            // Serialize imports so simultaneous files cannot register the same instrument.
            DB::table('modenadisable')->lockForUpdate()->first();
            $existing = Calibration_instrument::pluck('Instrument_no')->mapWithKeys(function ($number) {
                return [$this->key($number) => true];
            });
            $duplicates = [];
            $identifier = $config['fields']['Instrument_no']['label'];
            foreach ($rows as [$label, $data]) {
                $key = $this->key($data['Instrument_no']);
                if ($existing->has($key)) {
                    $duplicates[] = "$label: $identifier {$data['Instrument_no']} already exists or appears twice in this file.";
                }
                $existing->put($key, true);
            }
            if ($duplicates) {
                throw ValidationException::withMessages(['cal_details' => array_slice($duplicates, 0, 20)]);
            }

            $internal = $external = [];
            foreach ($rows as [, $data, $custom]) {
                $instrument = Calibration_instrument::create($data);
                $history = [
                    'instrument_id' => $instrument->id, 'Instrument_no' => $instrument->Instrument_no,
                    'Duedate' => $instrument->Duedate, 'Dateofcal' => $instrument->dateofcal, 'Status' => $instrument->Status,
                ];
                if ($instrument->Type === 'internal') {
                    $internal[] = $history + array_fill_keys(['Acc_error', 'M_instru', 'Certificate_no', 'M_reading',
                        'Instrument_reading', 'Error', 'Remarks', 'Report_no', 'Adj_made', 'Calibrated_by', 'Verified_by'], '--') + $custom;
                } else {
                    $external[] = $history + $custom;
                }
            }
            foreach (['calibration_internal' => $internal, 'calibration_external' => $external] as $table => $entries) {
                foreach (array_chunk($entries, 50) as $batch) {
                    DB::table($table)->insert($batch);
                }
            }

            return count($rows);
        });
    }

    private function checkArchive(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('This file is not a readable Word or Excel document.');
        }
        try {
            $bytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $bytes += $zip->statIndex($index)['size'];
                if ($bytes > 64 * 1024 * 1024) {
                    throw new \InvalidArgumentException('The document is too large once opened. Split the list into smaller files.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function spreadsheetTables(string $path, string $extension): iterable
    {
        $types = ['xlsx' => 'Xlsx', 'xls' => 'Xls', 'csv' => 'Csv'];
        if (!isset($types[$extension])) {
            throw new \InvalidArgumentException('Choose an Excel, CSV, or Word (.docx) file.');
        }
        $reader = IOFactory::createReader($types[$extension]);
        $reader->setReadDataOnly(true);
        $info = $reader->listWorksheetInfo($path);
        if (count($info) > 20) {
            throw new \InvalidArgumentException('Use up to 20 worksheets per upload.');
        }
        $cells = 0;
        foreach ($info as $sheetInfo) {
            $cells += $sheetInfo['totalRows'] * $sheetInfo['totalColumns'];
            if ($cells > 600000 || $sheetInfo['totalRows'] > self::LIMIT + 20 || $sheetInfo['totalColumns'] > 100) {
                throw new \InvalidArgumentException('Use up to 10,000 instruments and 100 columns per upload.');
            }
        }
        $book = $reader->load($path);
        try {
            foreach ($book->getWorksheetIterator() as $sheet) {
                if ($sheet->getTitle() === CalibrationImportTemplate::OPTION_SHEET && $sheet->getSheetState() !== 'visible') continue;
                yield $sheet->getTitle() => $sheet->toArray(null, false, false);
            }
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function wordTables(string $path): iterable
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('This file is not a readable Word document.');
        }
        try {
            $document = $zip->getFromName('word/document.xml');
        } finally {
            $zip->close();
        }
        $dom = new DOMDocument;
        if (!$document || stripos($document, '<!DOCTYPE') !== false || !@$dom->loadXML($document, LIBXML_NONET)) {
            throw new \InvalidArgumentException('The Word document could not be read.');
        }
        $xpath = new DOMXPath($dom);
        $namespace = $dom->documentElement->namespaceURI;
        if (!in_array($namespace, ['http://schemas.openxmlformats.org/wordprocessingml/2006/main',
            'http://purl.oclc.org/ooxml/wordprocessingml/main'], true)) {
            throw new \InvalidArgumentException('The file does not contain a Word document.');
        }
        $xpath->registerNamespace('w', $namespace);
        foreach ($xpath->query('/w:document/w:body/w:tbl') as $index => $table) {
            $rows = [];
            foreach ($xpath->query('./w:tr', $table) as $row) {
                $cells = [];
                foreach ($xpath->query('./w:tc', $row) as $cell) {
                    $paragraphs = [];
                    foreach ($xpath->query('./w:p', $cell) as $paragraph) {
                        $paragraphs[] = $xpath->evaluate('string(.)', $paragraph);
                    }
                    $cells[] = implode(' ', $paragraphs);
                }
                $rows[] = $cells;
            }
            yield 'Table '.($index + 1) => $rows;
        }
    }

    private function normalize(iterable $tables, array $config, string $extension): array
    {
        $departments = Departments::when(Schema::hasColumn('departments', 'is_active'), fn ($query) => $query->active())->get(['id', 'departmentname', 'code']);
        $lookup = [];
        foreach ($departments as $department) {
            foreach ([$department->departmentname, $department->code] as $value) {
                if (trim((string) $value) !== '') {
                    $lookup[$this->key($value)][$department->id] = $department->id;
                }
            }
        }
        $schema = app(CalibrationImportFields::class);
        $fields = $config['fields'];
        $aliases = [];
        foreach ($fields as $key => $field) {
            if ($field['legacy'] ?? false) {
                foreach (self::HEADINGS[$key] ?? [] as $heading) $aliases[$heading] = $key;
            }
        }
        foreach ($fields as $key => $field) $aliases[$schema->heading($field['label'])] = $key;
        $required = array_keys(array_filter($fields, fn ($field) => $field['required'] && !$field['method']));
        $result = $errors = $incomplete = [];
        foreach ($tables as $table => $rows) {
            $columns = [];
            foreach ($rows as $index => $row) {
                $label = $table.', row '.($index + 1);
                $values = array_map(function ($value) { return trim((string) $value); }, $row);
                if (!array_filter($values, 'strlen')) {
                    continue;
                }
                $headings = $unknown = $duplicated = [];
                foreach ($values as $column => $value) {
                    if ($value === '') continue;
                    $field = $aliases[$schema->heading($value)] ?? null;
                    if (!$field) {
                        $unknown[] = $value;
                        continue;
                    }
                    if (isset($headings[$field])) $duplicated[] = $fields[$field]['label'];
                    $headings[$field] = $column;
                }
                if ((isset($headings['Instrument_no']) && (count($headings) > 1 || !$columns))
                    || (!$columns && isset($headings['Type']) && count($headings) > 1)) {
                    $missing = array_diff($required, array_keys($headings));
                    if ($missing) {
                        $incomplete[] = "$label: Missing headings for ".implode(', ', array_map(fn ($key) => $fields[$key]['label'], $missing)).'.';
                    }
                    if ($duplicated) $incomplete[] = "$label: Duplicate headings: ".implode(', ', $duplicated).'.';
                    if ($unknown && $config['configured']) {
                        $incomplete[] = "$label: Unrecognized headings: ".implode(', ', $unknown).'. Download the current template.';
                    }
                    $columns = $headings;
                    continue;
                }
                if (!$columns) continue;
                if (count($result) >= self::LIMIT) {
                    throw new \InvalidArgumentException('Split the list into files of up to 10,000 instruments.');
                }
                try {
                    [$data, $custom] = $this->instrument($values, $columns, $lookup, $config, $extension);
                    $result[] = [$label, $data, $custom];
                } catch (\InvalidArgumentException $error) {
                    $errors[] = $label.': '.$error->getMessage();
                    if (count($errors) >= 20) {
                        break 2;
                    }
                }
            }
        }

        $errors = array_merge($errors, $incomplete);
        if ($errors || !$result) {
            throw ValidationException::withMessages(['cal_details' => array_slice($errors, 0, 20) ?:
                ['No instrument rows found. Include a table with the required headings and at least one instrument.']]);
        }

        return $result;
    }

    private function instrument(array $row, array $columns, array $departments, array $config, string $extension): array
    {
        $fields = $config['fields'];
        $method = $this->key($row[$columns['Type'] ?? -1] ?? '');
        if (!in_array($method, ['internal', 'external'], true)) {
            throw new \InvalidArgumentException($fields['Type']['label'].' must be Internal or External.');
        }

        $data = $custom = [];
        foreach ($fields as $key => $field) {
            if ($key === 'Duedate') continue;
            $value = $row[$columns[$key] ?? -1] ?? '';
            $label = $field['label'];
            if ($field['method'] && $field['method'] !== $method) {
                if ($value !== '' && isset($field['storage'])) throw new \InvalidArgumentException("$label applies only to {$field['method']} instruments.");
                continue;
            }
            if (in_array($field['type'], ['file', 'file_multiple'], true) && ($field['required'] || $value !== '')) {
                throw new \InvalidArgumentException("$label requires an attachment. Use the instrument form to upload it.");
            }
            if ($value === '' && $field['required']) {
                throw new \InvalidArgumentException(isset($columns[$key]) ? "Enter a value for $label." : "Add the $label column for $method instruments.");
            }
            if (strpos($value, '=') === 0) throw new \InvalidArgumentException("Replace formulas in $label with their values.");
            $value = $value === '' ? null : $this->validateValue($value, $field, $departments, $extension);
            if (isset($field['storage'])) {
                $column = $field['storage'];
                $reserved = ['id', 'instrument_id', 'instrument_no', 'duedate', 'dateofcal', 'status', 'created_at', 'updated_at',
                    'acc_error', 'm_instru', 'certificate_no', 'm_reading', 'instrument_reading', 'error', 'remarks',
                    'report_no', 'adj_made', 'calibrated_by', 'verified_by'];
                if (in_array(strtolower($column), $reserved, true) || array_key_exists($column, $custom)) {
                    throw new \InvalidArgumentException("$label conflicts with another calibration field. Update its configuration before importing.");
                }
                $custom[$column] = $value;
            } elseif (isset($columns[$key]) || $field['required']) {
                $data[$key] = $value;
            }
        }
        $data['Type'] = $method;
        $due = null;
        if (!empty($data['dateofcal'])) {
            $due = CalibrationStatus::calculateDueDate($data['dateofcal'], $data['Frequency'] ?? null);
            if (!$due) {
                $frequencyLabel = $fields['Frequency']['label'] ?? 'Calibration frequency';
                throw new \InvalidArgumentException('Enter a valid '.$frequencyLabel.' when supplying '.$fields['dateofcal']['label'].'.');
            }
        }
        if (!$config['standardRules']) $data['Instru_Manufacturer'] = $data['Instru_Manufacturer'] ?? '--';
        $data['Duedate'] = $due;
        $data['Status'] = CalibrationStatus::statusForDueDate($due, Carbon::today('Asia/Riyadh'));
        if ($config['saveStandardRules']) {
            $data['calibration_field_rules'] = json_encode($config['standardRules']);
        }
        return [$data, $custom];
    }

    private function validateValue(string $value, array $field, array $departments, string $extension)
    {
        $label = $field['label'];
        switch ($field['type']) {
            case 'department':
                $ids = $departments[$this->key($value)] ?? [];
                if (count($ids) !== 1) throw new \InvalidArgumentException("$label must be an active, unambiguous department name or code.");
                return reset($ids);
            case 'date':
                return $this->date($value, $label);
            case 'datetime-local':
                if (in_array($extension, ['xls', 'xlsx'], true) && is_numeric($value) && (float) $value >= 1 && (float) $value <= 2958465) {
                    return Date::excelToDateTimeObject((float) $value)->format('Y-m-d\TH:i');
                }
                foreach (['d-M-Y H:i', 'Y-m-d\TH:i', 'Y-m-d H:i'] as $format) {
                    $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
                    if ($date && strcasecmp($date->format($format), $value) === 0) return $date->format('Y-m-d\TH:i');
                }
                break;
            case 'select':
            case 'radio':
            case 'multiselect':
            case 'checkbox':
                $multiple = in_array($field['type'], ['multiselect', 'checkbox'], true);
                $choices = $multiple ? explode(';', $value) : [$value];
                $ids = [];
                foreach ($choices as $choice) {
                    $matches = array_keys(array_filter($field['options'], fn ($option) => $this->key($option) === $this->key($choice)));
                    if (count($matches) !== 1) throw new \InvalidArgumentException("$label must use the configured choices: ".implode(', ', $field['options']).'.');
                    $ids[] = (string) reset($matches);
                }
                return $multiple ? json_encode(array_values(array_unique($ids))) : $ids[0];
            case 'number':
                if (is_numeric($value)) return $value;
                break;
            case 'email':
                if (filter_var($value, FILTER_VALIDATE_EMAIL)) return $value;
                break;
            case 'time':
                if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) return $value;
                break;
            case 'month':
                if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) return $value;
                break;
            case 'week':
                if (preg_match('/^(\d{4})-W(0[1-9]|[1-4]\d|5[0-3])$/', $value, $parts)
                    && (new DateTimeImmutable)->setISODate((int) $parts[1], (int) $parts[2])->format('o-\WW') === $value) return $value;
                break;
            default:
                return $value;
        }
        throw new \InvalidArgumentException("$label must match this format: {$field['hint']}.");
    }

    private function date(?string $value, string $label): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_numeric($value) && (float) $value >= 1 && (float) $value <= 2958465) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        $date = CalibrationDate::parse($value);
        if ($date) return $date->format('Y-m-d');
        throw new \InvalidArgumentException("Use a valid $label in DD-MMM-YYYY format, for example 10-Oct-2026.");
    }

    private function key($value): string
    {
        return mb_strtolower(trim((string) $value));
    }
}
