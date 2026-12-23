<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerSurveyRequester extends Model
{
    protected $fillable = [
        'name',
        'email'
    ];

    public function user()
    {
        return $this->belongsTo('App\User');
    }
}
