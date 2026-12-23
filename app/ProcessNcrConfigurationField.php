<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProcessNcrConfigurationField extends Model
{
    use SoftDeletes;
    protected $table = 'process_ncr_configuration_fields';
    protected $fillable = [
        'field_name',
        'field_type',
        'display_label',
        'is_mandatory',
        'deleted_at'
    ];
    protected $casts = ['deleted_at' => 'datetime'];  
    public $timestamps = true;
}
