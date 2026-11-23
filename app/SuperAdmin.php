<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class SuperAdmin extends Authenticatable
{
    
    use Notifiable;

    public function canPlatform($permission)
    {
        return \App\Tenancy\PlatformAccess::allows($this, $permission);
    }

    public function getConnectionName()
    {
        return config('tenancy.enabled') ? config('tenancy.central_connection') : parent::getConnectionName();
    }


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'mfa_secret', 'mfa_recovery_hashes',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'platform_enabled' => 'boolean',
        'security_version' => 'integer',
        'mfa_confirmed_at' => 'datetime',
        'mfa_last_counter' => 'integer',
    ];
}
