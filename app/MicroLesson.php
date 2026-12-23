<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class MicroLesson extends Model
{
    protected $fillable = ['title', 'topic', 'summary', 'body', 'minutes', 'question', 'choices', 'answer', 'feedback'];
    protected $casts = ['choices' => 'array', 'answer' => 'integer', 'published_at' => 'datetime'];
    protected $hidden = ['answer'];

    public static function trackingReady(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasTable('micro_lessons')
            && \Illuminate\Support\Facades\Schema::hasTable('micro_lesson_progress');
    }

    public static function isoStarterLessons(): array
    {
        return require database_path('data/iso_awareness_lessons.php');
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at');
    }
}
