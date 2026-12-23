<?php

namespace App\Services;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class VendorImportSheet
{
    public const TYPES = ['Critical' => 'critical', 'Semi-Critical' => 'semi_critical', 'Non-Critical' => 'non_critical'];
    public const FREQUENCIES = [
        'Quarterly' => 'quarterly', 'Half Year' => 'half_year', 'One Year' => 'one_year',
        '1.5 Year' => 'one_half_year', 'Two Year' => 'two_year', 'Three Year' => 'three_year',
        'Four Year' => 'four_year', 'Five Year' => 'five_year',
    ];

    public function workbook(): Spreadsheet
    {
        $columns = [
            'Vendor Name' => ['Required', 'Vendor or company name.'],
            'Email' => ['Required', 'One valid email address.'],
            'Product Service' => ['Required', 'Product or service supplied by the vendor.'],
            'Frequency of Evaluation' => ['Required', implode(', ', array_keys(self::FREQUENCIES))],
            'Vendor Type' => ['Optional', implode(', ', array_keys(self::TYPES))],
            'Approved Date' => ['Optional', 'Previous approval date. Use YYYY-MM-DD or an Excel date, up through today.'],
            'Country' => ['Optional', 'Use the country name shown in the application.'],
            'Location' => ['Optional', 'Vendor location or address.'],
            'Contact' => ['Optional', 'Vendor contact number. Format as text to preserve leading zeros.'],
            'Year Establishment' => ['Optional', 'Four-digit establishment year.'],
            'Certified Standards' => ['Optional', 'Use configured standard names, separated by commas.'],
            'Vendor Account Number' => ['Optional', 'Enter both ERP identity fields together.'],
            'Vendor Legal Entity' => ['Optional', 'Enter both ERP identity fields together.'],
        ];
        $workbook = new Spreadsheet();
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('Vendor Import')->fromArray(array_keys($columns), null, 'A1');
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        $sheet->getDefaultColumnDimension()->setWidth(24);
        $sheet->getStyle('F2:F501')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        foreach (['I', 'L', 'M'] as $column) {
            $sheet->getStyle($column.'2:'.$column.'501')->getNumberFormat()->setFormatCode('@');
        }
        foreach (['D' => self::FREQUENCIES, 'E' => self::TYPES] as $column => $options) {
            $validation = $sheet->getCell($column.'2')->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST)->setAllowBlank($column === 'E')->setShowDropDown(true)
                ->setShowErrorMessage(true)->setError('Choose a value from the list.')
                ->setFormula1('"'.implode(',', array_keys($options)).'"')->setSqref($column.'2:'.$column.'501');
        }

        $instructions = $workbook->createSheet()->setTitle('Instructions');
        $instructions->fromArray(['Column', 'Required?', 'Accepted values and instructions'], null, 'A1');
        foreach ($columns as $header => [$required, $guidance]) {
            $instructions->fromArray([$header, $required, $guidance], null, 'A'.($instructions->getHighestRow() + 1));
        }
        $instructions->getStyle('A1:C1')->getFont()->setBold(true);
        $instructions->getColumnDimension('A')->setWidth(30);
        $instructions->getColumnDimension('B')->setWidth(14);
        $instructions->getColumnDimension('C')->setWidth(110);
        return $workbook;
    }

    private const HEADINGS = [
        'vendor_name' => ['vendor_name', 'vendorname', 'vendor', 'supplier_name', 'company_name', 'name_of_vendor'],
        'email' => ['email', 'email_address', 'vendor_email', 'vendor_email_address', 'contact_email', 'email_id'],
        'product_service' => ['product_service', 'product_or_service', 'products_or_services', 'product_and_service', 'products_and_services', 'product_services', 'scope'],
        'frequency_of_evaluation' => ['frequency_of_evaluation', 'evaluation_frequency', 'frequency', 'evaluation_interval'],
        'vendor_type' => ['vendor_type', 'vendor_criticality'],
        'year_establishment' => ['year_establishment', 'year_of_establishment', 'establishment_year'],
        'approved_date' => ['approved_date', 'previous_approved_date', 'previous_approval_date', 'approval_date'],
        'country' => ['country'],
        'location' => ['location'],
        'contact' => ['contact', 'contact_number'],
        'certified_standards' => ['certified_standards', 'iso_standards'],
        'vendor_account_number' => ['vendor_account_number'],
        'vendor_legal_entity' => ['vendor_legal_entity'],
    ];

    public function read(string $path): array
    {
        try {
            $book = IOFactory::createReaderForFile($path)->setReadDataOnly(true)->load($path);
        } catch (\PhpOffice\PhpSpreadsheet\Exception $exception) {
            throw ValidationException::withMessages(['excel_data' => 'The workbook could not be read. Upload a valid Excel workbook.']);
        }

        try {
            foreach ($book->getWorksheetIterator() as $sheet) {
                $lastColumn = $sheet->getHighestDataColumn();
                $lastRow = $sheet->getHighestDataRow();
                foreach ($sheet->rangeToArray('A1:'.$lastColumn.min(30, $lastRow), null, false, false, true) as $line => $cells) {
                    $fields = [];
                    foreach ($cells as $column => $heading) {
                        $key = $this->headingKey($heading);
                        foreach (self::HEADINGS as $field => $names) {
                            if (in_array($key, $names, true)) $fields[$column] = $field;
                        }
                    }
                    if (array_diff(['vendor_name', 'email', 'product_service', 'frequency_of_evaluation'], $fields)) continue;
                    if (count($fields) !== count(array_unique($fields))) {
                        throw ValidationException::withMessages(['excel_data' => 'Row '.$line.' has duplicate vendor column headings.']);
                    }

                    $records = [];
                    for ($row = $line + 1; $row <= $lastRow; $row++) {
                        $record = [];
                        foreach ($fields as $column => $field) {
                            $record[$field] = $sheet->getCell($column.$row)->getValue();
                        }
                        if (collect($record)->contains(fn ($value) => filled($value))) $records[$row - 2] = $record;
                        if (count($records) > 500) {
                            throw ValidationException::withMessages(['excel_data' => 'Use up to 500 vendor rows at a time.']);
                        }
                    }
                    return $records;
                }
            }
        } finally {
            $book->disconnectWorksheets();
        }

        throw ValidationException::withMessages(['excel_data' => 'No vendor header row found. Include Vendor Name, Email, Product Service, and Frequency of Evaluation.']);
    }

    private function headingKey($value): string
    {
        $heading = preg_replace('/\s*\((required|optional)\)\s*$/i', '', (string) $value);
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($heading)), '_');
    }

    public function normalize(array $row): array
    {
        foreach (self::HEADINGS as $key => $aliases) {
            foreach ($aliases as $alias) {
                if (blank($row[$key] ?? null) && filled($row[$alias] ?? null)) $row[$key] = $row[$alias];
            }
        }
        foreach ($row as $field => $value) {
            if (is_string($value)) $row[$field] = trim(str_replace(["\xc2\xa0", "\xe2\x80\x8b"], [' ', ''], $value));
        }
        return $row;
    }

    public function option($value, array $options): ?string
    {
        $key = $this->optionKey($value);
        foreach ($options as $label => $stored) {
            if ($key === $this->optionKey($label) || $key === $this->optionKey($stored)) return $stored;
        }
        return null;
    }

    private function optionKey($value): string
    {
        return preg_replace('/[^a-z0-9.]/', '', strtolower(trim((string) $value)));
    }

    public function approvalDate($value): ?string
    {
        if (blank($value)) return null;
        try {
            if (is_numeric($value) && $value > 0 && $value < 100000) {
                $date = Carbon::instance(Date::excelToDateTimeObject((float) $value));
            } else {
                $text = trim((string) $value);
                $date = Carbon::createFromFormat('!Y-m-d', $text);
                if (!$date || $date->toDateString() !== $text) return null;
            }
            return $date->startOfDay()->lte(today()) ? $date->toDateString() : null;
        } catch (\Exception $exception) {
            return null;
        }
    }
}
