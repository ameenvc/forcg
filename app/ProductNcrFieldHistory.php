<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use \Illuminate\Database\Eloquent\SoftDeletes;

class ProductNcrFieldHistory extends Model
{
    use SoftDeletes;
    protected $table = 'product_ncr_field_histories';
    protected $fillable = [
        'field_name',
        'previous_name',
        'updated_name',
        'initial_name',
        'modifier',
        'modified_at'
    ];
    protected $casts = ['deleted_at' => 'datetime'];  
    public $timestamps = true;
    
    public function modifierDetails(){
        return $this->belongsTo(User::class,'modifier','id');
    }
}
