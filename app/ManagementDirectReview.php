<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManagementDirectReview extends Model
{
    protected $casts = ['input_evidence' => 'array', 'escalated' => 'boolean', 'reviewed_at' => 'datetime', 'completed_at' => 'datetime'];

    protected $fillable = [
        'submission_key', 'source', 'title', 'actor_guard', 'actor_id', 'actor_name',
        'reviewed_at', 'review_comment', 'action', 'owner_id', 'due_date', 'completed_at', 'completed_by',
    ];


    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }
}
