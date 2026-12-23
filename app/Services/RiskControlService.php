<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RiskControlService
{
    public function ready(): bool
    {
        return Schema::hasTable('risk_controls') && Schema::hasTable('risk_control_tests') && Schema::hasTable('risk_control_changes');
    }

    private function lockOpenRisk($id): void
    {
        $risk=DB::table('risks')->where('Rid',$id)->whereNull('deleted_at')->lockForUpdate()->first();
        abort_unless($risk,404);abort_if($risk->action_status==='Closed',403,'This risk is closed.');
    }

    public function priority(array $summary): int
    {
        $rank=['ineffective'=>0,'partially_effective'=>1,'inconclusive'=>1,'effective'=>5];
        $priority=$rank[$summary['accepted']->outcome??'']??3;
        if($summary['latest']&&$summary['latest']->review_state==='pending')$priority=min($priority,$rank[$summary['latest']->outcome]??3);
        return $summary['overdue']?min(2,$priority):$priority;
    }

    public function query()
    {
        $latest=DB::table('risk_control_tests as t')->select('t.id')->whereColumn('t.control_id','c.id')->whereColumn('t.definition_version','c.version')->orderByDesc('t.tested_on')->orderByDesc('t.id')->limit(1);
        $accepted=(clone $latest)->where('t.review_state','accepted');
        return DB::table('risk_controls as c')->join('risks as r','r.Rid','=','c.risk_id')->whereNull('r.deleted_at')
            ->select('c.*','r.grp_id','r.riskname','r.action_status','r.riskreviewer_id')->selectSub($latest,'latest_test_id')->selectSub($accepted,'accepted_test_id')->selectSub(DB::table('risk_control_tests as p')->selectRaw('COUNT(*)')->whereColumn('p.control_id','c.id')->where('p.review_state','pending'),'pending_count');
    }

    public function present($control,$latest,$accepted): array
    {
        $closed=($control->action_status??'')==='Closed';
        $anchor=Carbon::parse($accepted?$accepted->tested_on:$control->updated_at)->startOfDay();
        $due=$anchor->addDays((int)$control->interval_days);
        $state=$closed?'risk closed':($control->archived?'archived':(!$latest?'not tested':($latest->review_state==='pending'?'awaiting review':($latest->review_state==='returned'?'further testing required':$latest->outcome))));
        return ['state'=>$state,'latest'=>$latest,'accepted'=>$accepted,'due'=>$due->toDateString(),'pending_count'=>(int)($control->pending_count??0),'overdue'=>!$closed&&!$control->archived&&$due->lt(Carbon::today())];
    }

    public function summaries($controls)
    {
        $ids=collect($controls)->pluck('latest_test_id')->merge(collect($controls)->pluck('accepted_test_id'))->filter()->unique();
        $tests=DB::table('risk_control_tests')->whereIn('id',$ids)->get()->keyBy('id');
        return collect($controls)->map(function($control)use($tests){$control->summary=$this->present($control,$tests->get($control->latest_test_id),$tests->get($control->accepted_test_id));return $control;});
    }

    public function forRisk($id)
    {
        if(!$this->ready())return collect();
        return $this->summaries($this->query()->where('c.risk_id',$id)->where('c.archived',false)->orderBy('c.name')->get());
    }

    public function change($id,array $values,int $actor,string $type,string $reason='')
    {
        try{return DB::transaction(function()use($id,$values,$actor,$type,$reason){
            $before=$id?DB::table('risk_controls')->where('id',$id)->lockForUpdate()->first():null;
            if($id)abort_unless($before,404);
            $this->lockOpenRisk($before?$before->risk_id:$values['risk_id']);
            if($id){
                abort_unless($before,404);$expected=$values['expected_version']??null;unset($values['expected_version']);
                abort_unless((int)$expected===(int)$before->version,409,'The control changed. Reload before editing.');
                $changed=false;foreach($values as $field=>$value)if((string)($before->$field??'')!==(string)$value)$changed=true;
                if(!$changed)return $id;
                $values['version']=$before->version+1;$values['updated_at']=now();DB::table('risk_controls')->where('id',$id)->update($values);
            }else{$values['version']=1;$values['created_at']=$values['updated_at']=now();$id=DB::table('risk_controls')->insertGetId($values);}
            DB::table('risk_control_changes')->insert(['control_id'=>$id,'actor_id'=>$actor,'actor_type'=>$type,'action'=>$before?'updated':'created','before'=>$before?json_encode($before):null,'after'=>json_encode(DB::table('risk_controls')->where('id',$id)->first()),'reason'=>$reason,'created_at'=>now()]);
            return $id;
        });}catch(\Illuminate\Database\QueryException $e){if(in_array((string)$e->getCode(),['23000','23505'],true))throw ValidationException::withMessages(['name'=>'A control with this name already exists for this risk.']);throw $e;}
    }

    public function record(int $id,array $data,int $actor,string $type)
    {
        return DB::transaction(function()use($id,$data,$actor,$type){
            $control=DB::table('risk_controls')->where('id',$id)->lockForUpdate()->first();abort_unless($control&&!$control->archived,409,'This control is archived.');
            $this->lockOpenRisk($control->risk_id);
            if((int)$data['definition_version']!==(int)$control->version)throw ValidationException::withMessages(['findings'=>'The control definition changed. Reload before recording the test.']);
            $existing=DB::table('risk_control_tests')->where('control_id',$id)->where('submission_key',$data['submission_key'])->first();
            if($existing){foreach(['tested_on','outcome','test_scope','findings','evidence_reference','correction_reason'] as $field)if(($existing->$field??'')!==($data[$field]??''))throw ValidationException::withMessages(['findings'=>'This submission key was already used with different test details. Reload before continuing.']);return (int)$existing->id;}
            if(DB::table('risk_control_tests')->where('control_id',$id)->where('tested_on',$data['tested_on'])->exists()&&mb_strlen(trim($data['correction_reason']??''))<10)throw ValidationException::withMessages(['correction_reason'=>'Explain why this dated test is being corrected or repeated. The earlier test will be retained.']);
            $snapshot=(array)$control;unset($snapshot['created_at'],$snapshot['updated_at']);
            return DB::table('risk_control_tests')->insertGetId(['control_id'=>$id,'tested_on'=>$data['tested_on'],'definition_version'=>$control->version,'definition_snapshot'=>json_encode($snapshot),'outcome'=>$data['outcome'],'test_scope'=>$data['test_scope'],'findings'=>$data['findings'],'evidence_reference'=>$data['evidence_reference'],'correction_reason'=>$data['correction_reason']??null,'review_state'=>'pending','actor_id'=>$actor,'actor_type'=>$type,'submission_key'=>$data['submission_key'],'created_at'=>now(),'updated_at'=>now()]);
        });
    }

    public function review(int $id,string $decision,string $notes,int $actor,string $type): void
    {
        DB::transaction(function()use($id,$decision,$notes,$actor,$type){
            $test=DB::table('risk_control_tests')->where('id',$id)->lockForUpdate()->first();abort_unless($test,404);
            $control=DB::table('risk_controls')->where('id',$test->control_id)->lockForUpdate()->first();abort_unless($control&&!$control->archived,403,'This control is archived.');$this->lockOpenRisk($control->risk_id);
            abort_if((int)$test->actor_id===$actor&&$test->actor_type===$type,403,'A different reviewer must review the test.');
            if($test->review_state!=='pending'){
                abort_unless($test->review_state===$decision&&(int)$test->reviewer_id===$actor&&$test->reviewer_type===$type&&$test->review_notes===$notes,409,'This test has already been reviewed.');return;
            }
            DB::table('risk_control_tests')->where('id',$id)->update(['review_state'=>$decision,'review_notes'=>$notes,'reviewer_id'=>$actor,'reviewer_type'=>$type,'reviewed_at'=>now(),'updated_at'=>now()]);
        });
    }
}
