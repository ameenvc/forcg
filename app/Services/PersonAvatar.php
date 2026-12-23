<?php
namespace App\Services;

use App\User;
use Illuminate\Support\Facades\Schema;

/** Request-local, exact-name profile lookup for recorded activity identities. */
class PersonAvatar
{
    private $profiles=[];

    public function prime(array $names):void
    {
        $names=array_values(array_diff(array_unique(array_filter($names,'is_string')),array_keys($this->profiles)));
        if(!$names)return;
        foreach($names as $name)$this->profiles[$name]=null;
        if(!Schema::hasTable('users'))return;
        $users=User::withTrashed()->whereIn('name',$names)->get()->groupBy('name');
        foreach($users as $name=>$matches)if($matches->count()===1)$this->profiles[$name]=$matches->first();
    }

    public function present($person):array
    {
        $name=is_string($person)?$person:(data_get($person,'name')?:'Not recorded');
        if(is_string($person)){$this->prime([$name]);$profile=$this->profiles[$name]??null;}else $profile=$person;
        $file=data_get($profile,'profile_picture');$photo=data_get($profile,'photo');
        if(is_string($file)&&basename($file)===$file&&preg_match('/\.(png|jpe?g|webp|gif)$/i',$file)&&is_file(public_path('storage/profile/'.$file)))$photo=asset('storage/profile/'.rawurlencode($file));
        $words=preg_split('/[\s.]+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY);
        $initials=$words?mb_strtoupper(mb_substr($words[0],0,1).(count($words)>1?mb_substr(end($words),0,1):'')):'?';
        return ['employee_id'=>$profile instanceof User ? $profile->id : null, 'name'=>$name,'photo'=>$photo,'initials'=>$initials,'known'=>!in_array($name,['Not recorded','Not assigned','Reviewer not recorded','Reviewer not assigned','--','—'],true)];
    }
}
