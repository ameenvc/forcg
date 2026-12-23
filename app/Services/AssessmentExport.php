<?php

namespace App\Services;

use App\Http\Controllers\BrandedExportController;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class AssessmentExport
{
    public function download($query, string $format, bool $environmental, bool $itemView, array $ratings, array $fields, bool $archived)
    {
        $prefix = $environmental ? 'ENV' : 'OHS';
        $title = ($environmental ? 'Environmental Aspects' : 'Health and Safety Risk').' '.($itemView ? 'items' : 'assessments');
        $headings = ['Assessment reference', 'Activity', 'Department', 'Review status', 'Assessor'];
        $headings = array_merge($headings, $itemView
            ? array_merge(['Item reference', $environmental ? 'Aspect' : 'Hazard', 'Impact', 'Rating'], array_values($fields))
            : ['Items', 'High', 'Medium', 'Low / no significance']);
        $rowFor = function ($record) use ($itemView, $prefix, $environmental, $ratings, $fields, $archived) {
            $row = [$this->reference($prefix, $record->assessment_id),
                $record->activity, $record->departmentname, $archived ? 'Archived' : $record->status,
                $record->assessor_name ?? $record->assessment_owner];
            if (!$itemView) {
                return array_merge($row, [$record->item_count, $record->high_count, $record->medium_count, $record->low_count]);
            }

            $itemPrefix = $prefix.($environmental ? '-I' : '-R');
            $row = array_merge($row, [$record->item_id ? $this->reference($itemPrefix, $record->item_id) : '',
                $record->subject, $record->impact, $ratings[$record->rating] ?? $record->rating]);
            foreach (array_keys($fields) as $field) {
                $row[] = $record->$field;
            }

            return $row;
        };

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($query, $headings, $rowFor) {
                $output = fopen('php://output', 'w');
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, $headings);
                foreach ($query->cursor() as $record) {
                    fputcsv($output, array_map(function ($value) {
                        $value = (string) $value;

                        return preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value) ? "'".$value : $value;
                    }, $rowFor($record)));
                }
                fclose($output);
            }, strtolower($prefix).($itemView ? '-items.csv' : '-assessments.csv'), [
                'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store',
            ]);
        }

        if ($format === 'excel') {
            return app(BrandedExportController::class)->downloadSpreadsheet($title,
                array_merge([$headings], $query->get()->map($rowFor)->all()));
        }

        if ($itemView) {
            $fieldsByColumn = array_slice($headings, 9, null, true);
            $formatItem = $rowFor;
            $rowFor = function ($record) use ($formatItem, $fieldsByColumn) {
                $row = $formatItem($record);
                $information = [];
                foreach ($fieldsByColumn as $index => $label) {
                    if ($row[$index] !== null && $row[$index] !== '') {
                        $information[] = $label.': '.$row[$index];
                    }
                }

                [$assessmentRef, $activity, $department, $status, $assessor, $itemRef, $subject, $impact, $rating] = $row;
                $information[] = 'Assessor: '.$assessor;

                return [$assessmentRef, $activity, $department, $status, $itemRef, $subject, $impact, $rating, implode("\n", $information)];
            };
            $headings = ['Assessment reference', 'Activity', 'Department', 'Review status', 'Item reference',
                $environmental ? 'Aspect' : 'Hazard', 'Impact', 'Rating', 'Controls and scoring'];
        }
        if ($format === 'pdf') {
            $filename = strtolower($prefix).($itemView ? '-items.pdf' : '-assessments.pdf');

            return $this->pdf($query->cursor()->map($rowFor), $headings, $title, $filename, $itemView);
        }
        $rows = $query->get()->map($rowFor)->all();

        $report = ['title' => $title, 'reference' => '', 'subtitle' => '', 'facts' => [], 'landscape' => true, 'preserve_lines' => $itemView,
            'sections' => [['title' => 'Register', 'headings' => $headings, 'rows' => $rows]]];
        $brand = app(ExportBranding::class)->resolve();
        if ($format === 'print') {
            return response()->view('user.audit.document', [
                'report' => $report, 'brand' => $brand, 'printable' => true,
            ], 200, ['Cache-Control' => 'private, no-store']);
        }
        return app(AuditDocument::class)->download($report, $format);
    }

    private function pdf(iterable $rows, array $headings, string $title, string $filename, bool $itemView)
    {
        $directory = storage_path('app/mpdf');
        File::ensureDirectoryExists($directory);
        $pdf = new Mpdf(['orientation' => 'L', 'format' => 'A4', 'tempDir' => $directory]);
        $pdf->SetTitle($title);
        $pdf->SetFooter('{PAGENO} of {nbpg}');
        $pdf->WriteHTML(view('user.assessment.export-pdf-header', compact('title'))->render());

        // mPDF limits the size of each WriteHTML call and buffers an open table until it closes.
        $batch = [];
        $size = 0;
        $budget = max(1024, min(128000, (int) ini_get('pcre.backtrack_limit') - 4096));
        $wroteRows = false;
        foreach ($rows as $row) {
            $rowSize = strlen(implode('', array_map('e', $row))) + 64 * count($row);
            if ($batch && $size + $rowSize > $budget) {
                $pdf->WriteHTML(view('user.assessment.export-pdf-table', ['rows' => $batch] + compact('headings', 'itemView'))->render());
                $batch = [];
                $size = 0;
                $wroteRows = true;
            }
            $batch[] = $row;
            $size += $rowSize;
        }
        if ($batch || !$wroteRows) {
            $pdf->WriteHTML(view('user.assessment.export-pdf-table', ['rows' => $batch] + compact('headings', 'itemView'))->render());
        }

        return response($pdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function reference(string $prefix, $id): string
    {
        return $prefix.'-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
