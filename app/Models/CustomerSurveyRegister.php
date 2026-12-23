<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasCustomFieldFillableNew;

class CustomerSurveyRegister extends Model
{
    use HasCustomFieldFillableNew;

    protected $fillable = [
        'survey_register_uid',
        'user_id',
        'customer_id',
        'survey_type',
        'customer_emails',
    ];

    public function user()
    {
        return $this->belongsTo('App\User');
    }

    public function customer()
    {
        return $this->belongsTo('App\Customer');
    }
}
