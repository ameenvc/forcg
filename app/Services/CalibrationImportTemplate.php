<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CalibrationImportTemplate
{
    public const OPTION_SHEET = 'Calibration import options';

    public function download(array $fields)
    {
        return response()->streamDownload(function () use ($fields) {
            $book = $this->workbook($fields);
            try {
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'calibration-import.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function workbook(array $fields): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Instruments');
        $options = $book->createSheet()->setTitle(self::OPTION_SHEET)->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
        $index = 0;
        foreach ($fields as $key => $field) {
            $column = Coordinate::stringFromColumnIndex(++$index);
            $cell = $column.'1';
            $sheet->setCellValueExplicit($cell, $field['label'], DataType::TYPE_STRING);
            $requirement = $field['required'] ? 'Required' : 'Optional';
            if ($field['method']) $requirement .= ' for '.ucfirst($field['method']).' instruments';
            $sheet->getComment($cell)->getText()->createTextRun($requirement."\n".$field['hint']);
            $sheet->getColumnDimension($column)->setWidth(max(20, min(42, mb_strlen($field['label']) + 3)));
            $format = $field['type'] === 'date' ? 'dd-mmm-yyyy' : ($field['type'] === 'datetime-local' ? 'dd-mmm-yyyy hh:mm' : '@');
            if ($field['type'] !== 'number') $sheet->getStyle($column.':'.$column)->getNumberFormat()->setFormatCode($format);
            if ($field['options'] && in_array($field['type'], ['select', 'radio'], true)) {
                foreach (array_values($field['options']) as $row => $option) {
                    $options->setCellValueExplicit($column.($row + 1), $option, DataType::TYPE_STRING);
                }
                $range = 'CalibrationOptions'.$index;
                $book->addNamedRange(new NamedRange($range, $options, '$'.$column.'$1:$'.$column.'$'.count($field['options'])));
                $validation = new DataValidation;
                $validation->setType(DataValidation::TYPE_LIST)->setErrorStyle(DataValidation::STYLE_STOP)
                    ->setAllowBlank(true)->setShowDropDown(true)->setShowErrorMessage(true)
                    ->setError('Choose a configured option.')->setFormula1($range);
                $sheet->setDataValidation($column.'2:'.$column.'10001', $validation);
            }
        }
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:'.Coordinate::stringFromColumnIndex($index).'1')->getFont()->setBold(true);

        return $book;
    }
}
