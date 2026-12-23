<?php
namespace App\Services;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

/** Read-only expiry projection over the existing license register; never renews or emails. */
class LicenseDashboardService
{
    private $schema=[];
    private $resolver;
    private function columns($table){
        if(!isset($this->schema[$table]))$this->schema[$table]=$this->resolver?call_user_func($this->resolver,$table):(Schema::hasTable($table)?Schema::getColumnListing($table):[]);
        return $this->schema[$table];
    }
    private function date($value){
        $value=trim((string)$value);if(!$value)return null;
        foreach(['Y-m-d','Y-m-d H:i:s','d/m/Y','d-m-Y'] as $format){try{$d=Carbon::createFromFormat('!'.$format,$value,config('app.timezone'));if($d&&$d->format($format)===$value)return $d->startOfDay();}catch(\Exception $e){}}
        return null;
    }
    private function ids($value):array{
        $value=trim((string)$value);$list=json_decode($value,true);if(!is_array($list))$list=explode(',',$value);
        $ids=[];foreach($list as $id)if(is_scalar($id)&&preg_match('/^[1-9][0-9]*$/D',trim((string)$id)))$ids[]=trim((string)$id);
        return array_values(array_unique($ids));
    }
    private function hasAttachment($value):bool{
        foreach(explode(',',trim((string)$value)) as $part)if(!in_array(strtolower(trim($part)),['','null','none','[]'],true))return true;
        return false;
    }
    public function snapshot(bool $enabled,?callable $columns=null):array
    {
        $this->schema=[];$this->resolver=$columns;
        $result=['enabled'=>$enabled,'available'=>false,'counts'=>['total'=>0,'expired'=>0,'within_30'=>0,'within_60'=>0,'within_90'=>0,'later'=>0,'missing_expiry'=>0,'invalid_expiry'=>0,'no_attachment'=>null],
            'urgent'=>[],'urgent_total'=>0,'limit'=>6,'url'=>url('/user/compliance/licensepermits'),'renewal_workflow'=>false];
        if(!$enabled)return $result;
        $cols=$this->columns('license_permits');if(array_diff(['id','name','expirydate'],$cols))return $result;
        $fields=array_values(array_intersect(['id','name','expirydate','comp_id','compliance_auth_id','licensenumber','responsible','file','renewed_at'],$cols));
        $today=now()->startOfDay();
        try{
            $query=DB::table('license_permits')->select($fields);
            // Match the existing register's is_deleted=false scope rather than reviving NULL/deleted rows.
            if(in_array('is_deleted',$cols,true))$query->where('is_deleted',0);
            if(in_array('deleted_at',$cols,true))$query->whereNull('deleted_at');
            if(in_array('file',$cols,true))$result['counts']['no_attachment']=0;
            foreach($query->cursor() as $record){
                $row=(array)$record;$result['counts']['total']++;$expiry=$this->date($row['expirydate']);
                if(array_key_exists('file',$row)&&!$this->hasAttachment($row['file']))$result['counts']['no_attachment']++;
                if(!$expiry){$bucket=trim((string)$row['expirydate'])===''?'missing_expiry':'invalid_expiry';$days=null;}
                else{$days=(int)$today->diffInDays($expiry,false);$bucket=$days<0?'expired':($days<=30?'within_30':($days<=60?'within_60':($days<=90?'within_90':'later')));}
                $result['counts'][$bucket]++;
                if($bucket==='later')continue;
                $result['urgent_total']++;
                $labels=['expired'=>'Expired','within_30'=>$days===0?'Expires today':'Expires within 30 days','within_60'=>'Expires in 31–60 days','within_90'=>'Expires in 61–90 days','missing_expiry'=>'Expiry not recorded','invalid_expiry'=>'Invalid expiry date'];
                $renewed=$this->date($row['renewed_at']??null);
                $result['urgent'][]=['id'=>(int)$row['id'],'name'=>$row['name'],'reference'=>$row['compliance_auth_id']??'#'.$row['id'],'number'=>$row['licensenumber']??'',
                    'expiry'=>$expiry?$expiry->toDateString():null,'expiry_label'=>$expiry?$expiry->format('d M Y'):'Not available','days'=>$days,'bucket'=>$bucket,'status'=>$labels[$bucket],
                    'owner_ids'=>$this->ids($row['responsible']??''),'comp_id'=>$row['comp_id']??null,'last_renewed'=>$renewed?$renewed->format('d M Y'):null,
                    'owner'=>'Not recorded','department'=>'Not recorded','authority'=>'Not recorded','no_attachment'=>array_key_exists('file',$row)?!$this->hasAttachment($row['file']):null,
                    'renew_url'=>url('/user/compliance/renewlicensepermit/'.rawurlencode((string)$row['id'])),'sort'=>$bucket==='expired'?0:($expiry?1:2)];
                usort($result['urgent'],function($a,$b){return ($a['sort']<=>$b['sort'])?:strcmp($a['expiry']??'9999-12-31',$b['expiry']??'9999-12-31')?:($a['id']<=>$b['id']);});
                $result['urgent']=array_slice($result['urgent'],0,$result['limit']);
            }
            $ids=[];$complianceIds=[];foreach($result['urgent'] as $item){$ids=array_merge($ids,$item['owner_ids']);if($item['comp_id'])$complianceIds[]=$item['comp_id'];}
            $names=[];
            if($ids&&!array_diff(['id','name'],$this->columns('users'))){$q=DB::table('users')->whereIn('id',array_unique($ids));if(in_array('deleted_at',$this->columns('users'),true))$q->whereNull('deleted_at');$names=$q->pluck('name','id')->all();}
            $parents=[];$departments=[];$authorities=[];
            if($complianceIds&&in_array('Cid',$this->columns('compliance'),true)){
                $parentFields=array_values(array_intersect(['Cid','owner','authority'],$this->columns('compliance')));
                $q=DB::table('compliance')->whereIn('Cid',array_unique($complianceIds));if(in_array('deleted_at',$this->columns('compliance'),true))$q->whereNull('deleted_at');
                $parents=$q->get($parentFields)->keyBy('Cid')->all();$deptIds=[];$authorityIds=[];
                foreach($parents as $parent){if(isset($parent->owner))$deptIds[]=$parent->owner;if(isset($parent->authority))$authorityIds[]=$parent->authority;}
                if($deptIds&&!array_diff(['id','departmentname'],$this->columns('departments')))$departments=DB::table('departments')->whereIn('id',array_unique($deptIds))->pluck('departmentname','id')->all();
                // Compliance::regulatory includes historical authorities; retain the linked name here too.
                if($authorityIds&&!array_diff(['id','name'],$this->columns('regulatory_authorities')))$authorities=DB::table('regulatory_authorities')->whereIn('id',array_unique($authorityIds))->pluck('name','id')->all();
            }
            foreach($result['urgent'] as &$item){
                $owners=[];foreach($item['owner_ids'] as $id)if(isset($names[$id]))$owners[]=$names[$id];
                $item['owner']=$owners?implode(', ',$owners):($item['owner_ids']?'Assigned user unavailable':'Not recorded');
                if(count($owners)<count($item['owner_ids'])&&$owners)$item['owner'].=' · additional assignee unavailable';
                $parent=$parents[$item['comp_id']]??null;
                if($parent){$item['department']=$departments[$parent->owner??'']??'Not recorded';$item['authority']=$authorities[$parent->authority??'']??'Not recorded';}
                unset($item['owner_ids'],$item['comp_id'],$item['sort']);
            }unset($item);
            $result['available']=true;
        }catch(\Throwable $e){Log::warning('License dashboard source unavailable',['exception'=>get_class($e)]);$result['urgent']=[];$result['urgent_total']=0;foreach($result['counts'] as $key=>$unused)$result['counts'][$key]=null;}
        return $result;
    }
}
