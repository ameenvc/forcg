<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManagementReviewIsoConclusion extends Model
{
    public const STANDARDS = ['ISO 9001', 'ISO 14001', 'ISO 45001'];

    protected $fillable = [
        'schedule_id', 'standard', 'edition', 'suitability', 'adequacy', 'effectiveness', 'changes', 'resources', 'recorded_by',
    ];
}
