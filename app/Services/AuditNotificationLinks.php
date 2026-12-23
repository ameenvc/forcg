<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditNotificationLinks
{
    public function schedule(array $data): string
    {
        $id=$data['schedule_id']??$data['id']??null;
        $reference=$data['aud_id']??$data['audit_id']??null;
        if ((!is_scalar($id)||!ctype_digit((string)$id)||(int)$id<1) && is_string($reference)) {
            if (preg_match('/^AUD-0*([1-9][0-9]*)$/i',$reference,$matches)) $id=(int)$matches[1];
            elseif (Schema::hasTable('audit')) $id=DB::table('audit')->where('aud_id',$reference)->value('id');
        }
        $base=rtrim((string)($data['app_url']??config('app.url')),'/');
        if(!in_array(parse_url($base,PHP_URL_SCHEME),['https','http'],true)||!parse_url($base,PHP_URL_HOST))$base=rtrim(config('app.url'),'/');
        if(is_scalar($id)&&ctype_digit((string)$id)&&(int)$id>0)return $base.route('audit.record',['id'=>(int)$id],false);
        $filters=[];$year=$data['year']??null;if(is_scalar($year)&&ctype_digit((string)$year)&&(int)$year>=1900&&(int)$year<=9998)$filters['year']=(int)$year;
        return $base.route('audit.workspace',$filters,false);
    }
}
