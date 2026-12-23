<?php
namespace App\Services;

/** Presentation rules shared by Audit lists, details, dialogs and reports. */
class AuditPresentation
{
    public static function date($value,$time=false):string
    {
        if(!$value)return 'Not recorded';
        foreach(['Y-m-d H:i:s','Y-m-d','d-m-Y H:i:s','d-m-Y','d/m/Y','d-M-Y'] as $format){
            try{$date=\Carbon\Carbon::createFromFormat('!'.$format,(string)$value);if($date&&$date->format($format)===(string)$value)return $date->format('d M Y').($time&&strpos($format,'H:i')!==false?' · '.$date->format('H:i'):'');}catch(\Throwable $e){}
        }
        return (string)$value;
    }
    public static function auditReference($audit):string
    {
        $id=$audit->audit_schedule_id??$audit->id??null;
        return $id?'AUD-'.str_pad((string)$id,6,'0',STR_PAD_LEFT):(string)($audit->aud_id??'Not recorded');
    }
    public static function quarter($value):?int
    {
        if(!$value)return null;
        try{return (int)ceil(\Carbon\Carbon::parse($value)->month/3);}catch(\Throwable $error){return null;}
    }
    public static function auditCompleted($audit):bool
    {
        return strtoupper((string)($audit->completed??''))==='YES'||in_array($audit->status??'',['Completed','Permanently closed'],true);
    }
    public static function label($stage):string
    {
        return ['Planned'=>'Awaiting acceptance','Rejected'=>'Changes requested','Completed'=>'Awaiting final closure','Permanently closed'=>'Closed','HOD Review awaiting'=>'Awaiting department head review','Action Reviewed, OK'=>'Action plan accepted','Action Reviewed, Not OK'=>'Action plan needs changes','Actions Completed'=>'Ready for closure','Accomplished'=>'Closed','closed after due'=>'Closed after due date'][$stage]??($stage?:'Not recorded');
    }
    public static function tone($stage):string
    {
        if(in_array(strtolower((string)$stage),['closed','permanently closed','accomplished','approved','ok']))return 'success';
        if(in_array($stage,['Rejected','HOD Rejected','Need Improvement','Action Reviewed, Not OK','NC A']))return 'danger';
        if(in_array($stage,['Accepted','Actions Completed','Completed','Action Reviewed, OK']))return 'info';
        return 'pending';
    }
    public static function readableColors($text,$background,$fallback=['#25499c','#edf1ff']):array
    {
        $rgb=function($hex){if(!is_string($hex)||!preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6})$/i',$hex))return null;$hex=substr($hex,1);if(strlen($hex)===3)$hex=preg_replace('/(.)/','$1$1',$hex);return [hexdec(substr($hex,0,2)),hexdec(substr($hex,2,2)),hexdec(substr($hex,4,2))];};
        $lum=function($rgb){$v=array_map(function($c){$c=$c/255;return $c<=0.04045?$c/12.92:pow(($c+0.055)/1.055,2.4);},$rgb);return 0.2126*$v[0]+0.7152*$v[1]+0.0722*$v[2];};
        $a=$rgb($text);$b=$rgb($background);if(!$a||!$b)return $fallback;$x=$lum($a);$y=$lum($b);return (max($x,$y)+0.05)/(min($x,$y)+0.05)>=4.5?[$text,$background]:$fallback;
    }
    public static function typeColors($type):array
    {
        $fallback=['#25499c','#edf1ff'];$name=(string)($type->name??'');
        if(preg_match('/\bhigh\b/i',$name))$fallback=['#9d243e','#fde9ee'];
        elseif(preg_match('/\b(medium|moderate)\b/i',$name))$fallback=['#7a4d00','#fff0d1'];
        elseif(preg_match('/\blow\b/i',$name))$fallback=['#11644f','#e4f5ee'];
        return self::readableColors($type->text_color??null,$type->background_color??null,$fallback);
    }
    public static function conformance($value):string
    {
        $label=trim((string)$value);
        return ['ok'=>'Conforming (C)','conforming'=>'Conforming (C)','nc a'=>'Nonconforming (NC)','nc b'=>'Nonconforming (NC)','nca'=>'Nonconforming (NC)','ncb'=>'Nonconforming (NC)','nc'=>'Nonconforming (NC)','nonconforming'=>'Nonconforming (NC)','na'=>'Not applicable (N/A)','n/a'=>'Not applicable (N/A)'][strtolower($label)]??($label?:'Not assessed');
    }
    public static function filename($name):string{return preg_replace('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}-/i','',basename((string)$name));}
    public static function bytes($size):string{return $size>=1048576?round($size/1048576,1).' MB':max(1,(int)ceil($size/1024)).' KB';}
}
