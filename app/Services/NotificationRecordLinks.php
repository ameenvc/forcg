<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Resolve record identity, never a recipient/user ID or a browser-session value. */
class NotificationRecordLinks
{
    public function url(string $module,array $data): string
    {
        $definitions=[
            'risk'=>['route'=>'risk.detail','fallback'=>'risk.index','table'=>'risks','key'=>'Rid','reference'=>'grp_id','ids'=>['risk_record_id','riskid','Riskid'],'refs'=>['rid','risk_id','grp_id']],
            'objectives'=>['route'=>'user.objective.detail','fallback'=>'objectives.portfolio','table'=>'objectives','key'=>'Oid','reference'=>'objective_id','ids'=>['objective_record_id','Oid'],'refs'=>['objective_id']],
            'compliance'=>['route'=>'user.compliance.detail','fallback'=>'compliance.register','table'=>'compliance','key'=>'Cid','reference'=>'auth_id','ids'=>['compliance_record_id','Cid','compliance_id','id'],'refs'=>['auth_id','cid']],
            'finding'=>['route'=>'user.actionsystem.detailopen','fallback'=>'action.viewlist','ids'=>['id'],'refs'=>[]],
            'licenses'=>['fallback'=>'user.compliance.viewlicensepermit','ids'=>[],'refs'=>[]],
        ];
        $definitions['compliance-review']=array_merge($definitions['compliance'],['route'=>'user.compliance.review_status']);
        if(!isset($definitions[$module]))throw new \InvalidArgumentException('Unknown notification module.');
        $definition=$definitions[$module];$id=null;
        foreach($definition['ids'] as $field){$value=$data[$field]??null;if(is_scalar($value)&&ctype_digit((string)$value)&&(int)$value>0){$id=(int)$value;break;}}
        if(!$id&&isset($definition['table'])&&Schema::hasTable($definition['table']))foreach($definition['refs'] as $field){$reference=$data[$field]??null;if(!is_scalar($reference)||trim((string)$reference)==='')continue;$matches=DB::table($definition['table'])->where($definition['reference'],(string)$reference)->limit(2)->pluck($definition['key']);if($matches->count()===1){$id=(int)$matches->first();break;}}
        if(!$id&&in_array($module,['compliance','compliance-review'],true)&&Schema::hasTable('compliance')){
            foreach($definition['refs'] as $field){$reference=$data[$field]??null;if(is_string($reference)&&preg_match('/^LEG-([0-9]{6,})$/',$reference,$match)){$candidate=(int)$match[1];if($candidate>0&&DB::table('compliance')->where('Cid',$candidate)->exists()){$id=$candidate;break;}}}
        }
        $path=$id?route($definition['route'],['id'=>$id],false):route($definition['fallback'],[],false);
        $base=rtrim((string)($data['app_url']??config('app.url')),'/');if(!in_array(parse_url($base,PHP_URL_SCHEME),['http','https'],true)||!parse_url($base,PHP_URL_HOST))$base=rtrim(config('app.url'),'/');
        return $base.$path;
    }
}
