<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManagementReviewDecision extends Model
{
    protected $fillable = ['schedule_id', 'source', 'title', 'decision', 'owner_id', 'due_date', 'completed_at'];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }
}
