<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class CourseLabel extends Model
{
    protected $fillable = [
        'courses_id',
        'label',
        'is_deleted'
    ];

    public static function supportsDeletionFlag(): bool
    {
        return Schema::hasColumn((new static())->getTable(), 'is_deleted');
    }

    public function scopeActive($query)
    {
        return static::supportsDeletionFlag() ? $query->where('is_deleted', false) : $query;
    }

    public function course()
    {
        return $this->belongsTo('App\Course', 'courses_id', 'id');
    }
}
