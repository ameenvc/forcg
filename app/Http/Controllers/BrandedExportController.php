<?php
namespace App\Http\Controllers;

use App\Services\ExportBranding;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BrandedExportController extends Controller
{
    public function __construct(){$this->middleware(['auth:web,admin','mfa','throttle:12,1']);}
    public function spreadsheet(Request $request)
    {
        $data=$request->validate(['format'=>'nullable|in:excel,word,pdf','title'=>'required|string|max:190','scope'=>'nullable|string|max:12000','rows'=>'required|array|min:1|max:5000','rows.*'=>'required|array|min:1|max:80','rows.*.*'=>'nullable|string|max:32000']);
        abort_if(array_sum(array_map('count',$data['rows']))>100000,422,'Export fewer cells at a time.');
        $scope = $data['scope'] ?? '';
        $format = $data['format'] ?? 'excel';
        if ($format !== 'excel') {
            $headings = array_shift($data['rows']);
            $report = [
                'title' => $data['title'],
                'subtitle' => $scope,
                'landscape' => $scope !== '' && count($headings) > 5,
                'sections' => [['title' => 'Exported records', 'headings' => $headings, 'rows' => $data['rows'], 'fitToPage' => $scope !== '']],
            ];
            if ($format === 'word') {
                return app(\App\Services\AuditDocument::class)->download($report, 'word');
            }

            $report += ['reference' => '', 'facts' => []];
            $brand = app(ExportBranding::class)->resolve();
            $directory = storage_path('app/mpdf');
            \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
            $pdf = new \Mpdf\Mpdf([
                'format' => 'A3', 'orientation' => 'L', 'tempDir' => $directory,
            ]);
            $pdf->WriteHTML(view('user.audit.document', compact('report', 'brand'))->render());

            return response($pdf->Output('', \Mpdf\Output\Destination::STRING_RETURN), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="register-export.pdf"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return $this->downloadSpreadsheet($data['title'], $data['rows'], [], $scope);
    }

    public function downloadSpreadsheet(string $title, array $rows, array $drawings = [], string $scope = '', bool $numericCells = false)
    {
        $data = compact('title', 'rows');
        $brand=app(ExportBranding::class)->resolve();$book=new Spreadsheet();$book->getProperties()->setCreator($brand['name'])->setCompany($brand['name'])->setTitle($data['title']);
        $sheet=$book->getActiveSheet();$sheet->setTitle('Export');$columns=max(4,max(array_map('count',$data['rows'])));$last=Coordinate::stringFromColumnIndex($columns);
        $sheet->mergeCells('C1:'.$last.'2');$sheet->setCellValueExplicit('C1',$brand['name'],DataType::TYPE_STRING);$sheet->getStyle('C1')->getFont()->setBold(true)->setSize(16);$sheet->getStyle('C1')->getAlignment()->setVertical('center');$sheet->getRowDimension(1)->setRowHeight(28);$sheet->getRowDimension(2)->setRowHeight(22);
        if($brand['path']){$logo=new Drawing();$logo->setName('Company logo');$logo->setPath($brand['path']);$logo->setWidthAndHeight(120,48);$logo->setCoordinates('A1');$logo->setOffsetY(max(0, (int) round((50 * 96 / 72 - $logo->getHeight()) / 2)));$logo->setWorksheet($sheet);}
        $sheet->mergeCells('A4:'.$last.'4');$sheet->setCellValueExplicit('A4',$data['title'],DataType::TYPE_STRING);$sheet->getStyle('A4')->getFont()->setBold(true)->setSize(13);
        $sheet->mergeCells('A5:'.$last.'5');$sheet->setCellValue('A5','Exported '.now()->timezone('Asia/Riyadh')->format('d M Y H:i').' · Asia/Riyadh');
        if ($scope !== '') {
            $sheet->mergeCells('A6:'.$last.'6');
            $sheet->setCellValueExplicit('A6', $scope, DataType::TYPE_STRING);
            $sheet->getStyle('A6')->getAlignment()->setWrapText(true);
            $sheet->getRowDimension(6)->setRowHeight(min(409, max(24, 15 * ceil(mb_strlen($scope) / ($columns * 22)))));
        }
        foreach ($data['rows'] as $index => $row) {
            foreach (array_values($row) as $column => $value) {
                $cell = Coordinate::stringFromColumnIndex($column + 1).($index + 7);
                $numeric = $numericCells && (is_int($value) || is_float($value));
                $sheet->setCellValueExplicit($cell, $numeric ? $value : (string) $value, $numeric ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
        if ($numericCells) {
            $lastDataColumn = Coordinate::stringFromColumnIndex(count(reset($data['rows'])));
            $sheet->setAutoFilter('A7:'.$lastDataColumn.(count($data['rows']) + 6));
        }
        $end=count($data['rows'])+6;$sheet->getStyle('A7:'.$last.'7')->getFont()->setBold(true);$sheet->getStyle('A7:'.$last.'7')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEDF2FF');
        $sheet->getStyle('A7:'.$last.$end)->getAlignment()->setWrapText(true)->setVertical('top');for($column=1;$column<=$columns;$column++)$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(24);
        foreach($data['rows'] as $index=>$row){$longest=max(array_map(function($v){return mb_strlen((string)$v);},$row));$sheet->getRowDimension($index+7)->setRowHeight(min(409,max(26,ceil($longest/22)*15+12)));}
        foreach ($drawings as $index => $path) {
            $rowNumber = $index + 7;
            $image = new Drawing();
            $image->setName('Document image');
            $image->setPath($path);
            $image->setWidthAndHeight(420, 360);
            $image->setCoordinates('B'.$rowNumber);
            $image->setOffsetY(5);
            $image->setWorksheet($sheet);
            $sheet->getRowDimension($rowNumber)->setRowHeight(max(26, $image->getHeight() * 0.75 + 10));
        }
        $footer=$sheet->getHeaderFooter();$company=str_replace('&','&&',mb_substr($brand['name'],0,150));$footer->setOddHeader('&L&G&C'.$company);$footer->setOddFooter('&L'.$company.'&RPage &P of &N');if($brand['path']){$printLogo=new \PhpOffice\PhpSpreadsheet\Worksheet\HeaderFooterDrawing();$printLogo->setName('Company print logo')->setPath($brand['path'])->setHeight(36);$footer->addImage($printLogo,\PhpOffice\PhpSpreadsheet\Worksheet\HeaderFooter::IMAGE_HEADER_LEFT);}
        $sheet->freezePane('A8');$sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1,7)->setFitToWidth(1)->setFitToHeight(0);
        $path=tempnam(storage_path('app'),'branded-export-');try{(new Xlsx($book))->save($path);}catch(\Throwable $error){@unlink($path);throw $error;}finally{$book->disconnectWorksheets();}
        $name=trim(preg_replace('/[^A-Za-z0-9_-]+/','-',$data['title']),'-')?:'company-export';
        return response()->download($path,$name.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Cache-Control'=>'private, no-store'])->deleteFileAfterSend(true);
    }
}
