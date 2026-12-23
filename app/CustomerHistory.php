<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CustomerHistory extends Model
{
    protected $fillable = [
        'customer_id',
        'filled_by_name',
        'filled_by_position',
        'comment',
        'evaluation_date',
        'evaluation_period',
        'overall_score',
        'status',
        'type',
        'answers',
        'is_deleted',
        'created_at',
        'updated_at',
        'survey_register_id',
        'survey_data',
    ];

    protected $casts = [
        'answers' => 'array'
    ];

    public function customerSurveyRegister()
    {
        return $this->belongsTo('App\Models\CustomerSurveyRegister', 'survey_register_id');
    }

}
