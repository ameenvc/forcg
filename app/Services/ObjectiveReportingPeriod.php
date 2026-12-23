<?php
namespace App\Services;

class ObjectiveReportingPeriod
{
    public function cycleRange(array $cycle):array
    {
        $dates=app(ObjectiveCycleService::class);$start=$dates->date($cycle['start']??null);$end=$dates->date($cycle['end']??null);
        if(!$start||!$end||$start>$end)return ['label'=>'Not set','years'=>[]];
        $from=\Carbon\Carbon::parse($start);$to=\Carbon\Carbon::parse($end);
        return ['label'=>$from->format('M Y').' – '.$to->format('M Y'),'years'=>range($from->year,$to->year)];
    }
    public function label($row): string
    {
        $year=trim((string)($row->year??''));$period=trim((string)($row->quarter??''));$state=trim((string)($row->state??''));
        if($year&&strpos($period,$year)===0)$period=trim(substr($period,strlen($year))," /-·\t\n\r");
        if($period===''){$period=['FirstQuarter'=>'Q1','SecondQuarter'=>'Q2','ThirdQuarter'=>'Q3','FourthQuarter'=>'Q4'][$state]??$state;}
        return implode(' · ',array_unique(array_filter([$year,$period],function($value){return $value!=='';})))?:'Not recorded';
    }
    public function key($row): string
    {
        $year=trim((string)($row->year??''));
        if(!preg_match('/^\d{4}$/',$year))preg_match('/\b(?:19|20|21)\d{2}\b/',(string)($row->quarter??''),$match);
        $year=preg_match('/^\d{4}$/',$year)?(int)$year:(int)($match[0]??0);
        $period=(string)($row->quarter??'');$month=0;
        $months=['jan'=>1,'feb'=>2,'mar'=>3,'apr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'aug'=>8,'sep'=>9,'oct'=>10,'nov'=>11,'dec'=>12];
        if(preg_match('/jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec/i',$period,$m))$month=$months[strtolower($m[0])];
        elseif(preg_match('/\bQ([1-4])\b/i',$period,$m))$month=((int)$m[1]-1)*3+1;
        elseif(preg_match('/\bH([12])\b/i',$period,$m))$month=((int)$m[1]-1)*6+1;
        // Annual rows belong to the full reporting year.
        if(!$month&&(trim($period)===''||preg_match('/year/i',(string)($row->frequency??''))))$month=12;
        return sprintf('%04d-%02d-%012d',$year,$month,(int)($row->slno??0));
    }
    public function ordered($rows){return collect($rows)->sortBy(function($row){return $this->key($row);})->values();}
}
