<?php
namespace App\Services;

use App\Objective;
use Illuminate\Support\Facades\DB;

class ObjectivePerformanceService
{
    public function forRecord(Objective $objective, ?int $year=null): array
    {
        $reports=DB::table('objreport')->where('Oid',$objective->Oid)->orderBy('slno')->get();
        return $this->present($objective,$reports,$year);
    }

    public function present(Objective $objective,$reports,?int $year=null): array
    {
        $years=collect($reports)->pluck('year')->filter(function($value){return preg_match('/^\d{4}$/',(string)$value);})->unique()->sortDesc()->values();
        $ordered=app(ObjectiveReportingPeriod::class)->ordered($reports);
        $rows=$ordered->filter(function($row)use($year){return !$year || (string)$row->year===(string)$year;})->map(function($row)use($objective){
            $target=is_numeric($row->target)?(float)$row->target:null;
            $actual=is_numeric($row->achieved)?(float)$row->achieved:null;
            $measurement=app(ObjectiveMeasurement::class);$outcome=$measurement->outcome($objective,$row);$spec=$measurement->spec($objective,$row);
            return ['target_display'=>$measurement->target($objective,$row),'actual_display'=>$measurement->actual($objective,$row),'method'=>(!empty($spec['legacy'])&&in_array($spec['method'],['range','milestone','yes_no'])?'legacy':$spec['method']),'unit'=>$spec['unit'],'range_lower'=>$spec['config']['lower']??null,'range_upper'=>$spec['config']['upper']??null,'id'=>$row->slno,'period'=>trim(implode(' · ',array_unique(array_filter([(string)$row->year,(string)$row->quarter,(string)$row->state]))))?:'Period not recorded','year'=>$row->year,'target'=>$target,'actual'=>$actual,'outcome'=>$outcome,'label'=>['unreported'=>'Not reported','criteria'=>'Criteria incomplete','met'=>'Target met','below'=>'Target not met'][$outcome]];
        })->values();
        $numeric=$rows->filter(function($row)use($objective){return $row['method']===$objective->target_nature&&(string)$row['unit']===(string)$objective->unit&&($row['target']!==null || $row['actual']!==null);});
        $values=$numeric->flatMap(function($row){return [$row['target'],$row['actual'],$row['range_lower'],$row['range_upper']];})->filter(function($value){return $value!==null&&is_numeric($value);});
        $min=min(0,$values->min()??0);$max=max(0,$values->max()??0);$range=$max-$min?:1;
        $points=['target'=>[],'actual'=>[],'lower'=>[],'upper'=>[]];$dots=[];$count=$rows->count();
        foreach($rows as $index=>$row){
            $x=40+($count>1?$index/($count-1)*720:360);
            foreach(['target','actual','lower','upper'] as $kind){
                if(in_array($kind,['lower','upper']))$row[$kind]=$row['method']==='range'&&is_numeric($row['range_'.$kind])?(float)$row['range_'.$kind]:null;
                if($kind==='target'&&$row['method']==='range')$row[$kind]=null;
                if((string)$row['unit']!==(string)$objective->unit||$row['method']!==$objective->target_nature)$row[$kind]=null;
                if($row[$kind]===null){$points[$kind][]=null;continue;}
                $y=210-($row[$kind]-$min)/$range*180;
                $points[$kind][]=round($x,2).','.round($y,2);
                $dots[]=['x'=>$x,'y'=>$y,'kind'=>$kind,'label'=>$row['period'].' · '.ucfirst($kind).' '.$row[$kind]];
            }
        }
        return ['rows'=>$rows,'years'=>$years,'year'=>$year,'total'=>$rows->count(),'reported'=>$rows->whereNotNull('actual')->count(),'met'=>$rows->where('outcome','met')->count(),'latest'=>$rows->last(),'points'=>$points,'dots'=>$dots,'min'=>$min,'max'=>$max,'unit'=>$objective->unit==='No sign'?'':$objective->unit];
    }
}
