<?php
namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/** Scoped report data is supplied by the controller, never fetched by client IDs here. */
class EnergyReport
{
    public function download($query, array $filters, string $format, EnergyPerformance $service)
    {
        $headers = ['EnPI','Site','From','To','Energy','Unit','Activity','Activity unit','Expected energy','Improvement %','Target %','Status','Quality','Comparability','Baseline ID','EnPI method','EnPI value','Evidence'];
        if ($format === 'excel') {
            $book = new Spreadsheet();
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('Energy Management');
            $sheet->fromArray($headers, null, 'A1');
            $sheet->getStyle('A1:R1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            $index = 2;
            foreach ($query->cursor() as $row) {
                $metric = $service->metrics($row);
                $indicator = $service->indicator($row);
                $values = [$row->name,$row->site,$row->period_start,$row->period_end,$row->energy,$row->energy_unit,$row->activity,$row->activity_unit,$row->expected_energy,$row->status==='Verified'?$metric['improvement']:null,$row->target_percent,$row->status,$row->quality,$row->comparability,$row->baseline_id,$row->baseline_method,$indicator['value'],$row->evidence];
                foreach ($values as $column => $value) {
                    $cell = Coordinate::stringFromColumnIndex($column+1).$index;
                    $numeric = in_array($column,[4,6,8,9,10,14,16],true) && $value!==null && is_numeric($value);
                    $sheet->setCellValueExplicit($cell,$numeric?(float)$value:(string)$value,$numeric?DataType::TYPE_NUMERIC:DataType::TYPE_STRING);
                }
                $index++;
            }
            $sheet->setAutoFilter('A1:R'.max(1,$index-1));
            foreach (range('A','R') as $column) $sheet->getColumnDimension($column)->setWidth(21);
            $path = tempnam(storage_path('app'),'energy-report-');
            try { (new Xlsx($book))->save($path); } catch (\Throwable $e) { @unlink($path);throw $e; } finally { $book->disconnectWorksheets(); }
            return response()->download($path,'energy-performance.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Cache-Control'=>'private, no-store'])->deleteFileAfterSend(true);
        }
        $rows = [];
        foreach ($query->cursor() as $row) {
            $metric = $service->metrics($row);
            $indicator = $service->indicator($row);
            $enpiUnit=$indicator['kind']==='ratio'?'actual / expected':($indicator['kind']==='intensity'?$row->energy_unit.'/'.$row->activity_unit:$row->energy_unit);
            $rows[] = [$row->name."\n".$row->site."\n".$row->period_start.' – '.$row->period_end,number_format($row->energy,3).' '.$row->energy_unit,$row->expected_energy===null?'—':number_format($row->expected_energy,3).' '.$row->energy_unit,$indicator['value']===null?'—':number_format($indicator['value'],4).' '.$enpiUnit,$row->status==='Verified'&&$metric['improvement']!==null?number_format($metric['improvement'],2).'% / target '.(float)$row->target_percent.'%':'—',$row->status.' / '.$row->quality,$row->comparability.($row->baseline_id?' / ENB-'.$row->baseline_id:''),$row->evidence];
        }
        return app(AuditDocument::class)->download(['title'=>'Energy performance results','subtitle'=>$filters['from'].' to '.$filters['to'].' · accessible records','landscape'=>true,'facts'=>['Report basis'=>'Verified comparable readings support performance evaluation. Provisional/voided records and estimates remain identified. Each EnPI is separate; energy units and boundaries are not combined.','Chart report'=>'Use the analysis page print / save PDF option to include the visible trend charts.'],'sections'=>[['title'=>'Monitoring results','headings'=>['EnPI / site / period','Actual energy','Expected energy','EnPI value','Improvement / target','Status / quality','Comparison / baseline','Evidence'],'rows'=>$rows]]],$format);
    }
}
