<?php
namespace App\Services;

use Illuminate\Validation\ValidationException;

class RiskAssessment
{
    const VERSION = '3x3-v1';
    public function version($risk): string
    {
        return hash_hmac('sha256',json_encode(array_map('strval',[$risk->Rid,$risk->impa,$risk->like,$risk->rank])),(string)config('app.key'));
    }
    public function factor($value, string $field): array
    {
        $labels = ['1'=>'Low','2'=>'Moderate','3'=>'High','Low'=>'Low','Moderate'=>'Moderate','High'=>'High'];
        if(!is_scalar($value) || !isset($labels[(string)$value]))throw ValidationException::withMessages([$field=>'Choose Low, Moderate or High.']);
        $label=$labels[(string)$value];
        return ['label'=>$label,'value'=>['Low'=>1,'Moderate'=>2,'High'=>3][$label]];
    }
    public function assess($impact,$likelihood,string $impactField='impa',string $likelihoodField='like'): array
    {
        $i=$this->factor($impact,$impactField);$l=$this->factor($likelihood,$likelihoodField);$score=$i['value']*$l['value'];
        return ['impa'=>$i['label'],'like'=>$l['label'],'score'=>$score,'rank'=>$score>=6?'High':($score>=3?'Moderate':'Low'),'criteria_version'=>self::VERSION];
    }
}
