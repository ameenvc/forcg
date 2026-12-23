<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManagementAgendaReview extends Model
{
    protected $fillable = ['schedule_id', 'topic_kind', 'topic_id', 'topic_title', 'reviewer_id', 'requested_by', 'reviewed_at', 'response_due', 'response_note'];
    protected $casts = ['reviewed_at' => 'datetime'];

    public function reviewer()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function meeting()
    {
        return $this->belongsTo(ManagementReviewSchedule::class, 'schedule_id');
    }

    public function topicAnchor(): string
    {
        return ($this->topic_kind === 'decision' ? 'decision-' : 'standing-agenda-').$this->topic_id;
    }
}
