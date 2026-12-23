<?php

namespace App\Services;

use App\CourseHeadingContent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CourseDelivery
{
    public function ready(): bool
    {
        return Schema::hasTable('course_delivery_assignments');
    }

    public function lessons(int $courseId)
    {
        return CourseHeadingContent::query()
            ->join('course_headings', 'course_headings.id', '=', 'course_heading_contents.course_headings_id')
            ->where('course_headings.courses_id', $courseId)
            ->where('course_headings.is_deleted', false)
            ->where('course_heading_contents.is_deleted', false)
            ->orderBy('course_headings.id')->orderBy('course_heading_contents.id')
            ->select('course_heading_contents.*');
    }

    public function assigned(int $userId): array
    {
        $assignments = DB::table('course_delivery_assignments as delivery')
            ->join('courses', 'courses.id', '=', 'delivery.course_id')
            ->where('delivery.user_id', $userId)->where('courses.published', true)->where('courses.is_deleted', false)
            ->select('delivery.*', 'courses.name as course_name')->orderBy('delivery.starts_at')->get();
        if ($assignments->isEmpty()) {
            return [];
        }
        $lessons = DB::table('course_heading_contents as lesson')
            ->join('course_headings as heading', 'heading.id', '=', 'lesson.course_headings_id')
            ->whereIn('heading.courses_id', $assignments->pluck('course_id'))
            ->where('heading.is_deleted', false)->where('lesson.is_deleted', false)
            ->orderBy('heading.id')->orderBy('lesson.id')
            ->get(['lesson.id', 'lesson.name', 'heading.courses_id']);
        $completed = DB::table('course_heading_content_users')->where('user_id', $userId)
            ->whereIn('course_heading_content_id', $lessons->pluck('id'))
            ->pluck('course_heading_content_id')->flip();
        $byCourse = $lessons->groupBy('courses_id');

        return $assignments->map(function ($assignment) use ($byCourse, $completed) {
            $courseLessons = $byCourse->get($assignment->course_id, collect());
            $assignment->total = $courseLessons->count();
            $assignment->completed = $courseLessons->filter(function ($lesson) use ($completed) {
                return $completed->has($lesson->id);
            })->count();
            $index = $courseLessons->search(function ($lesson) use ($completed) {
                return !$completed->has($lesson->id);
            });
            $assignment->next = $index === false ? null : $courseLessons->get($index);
            $assignment->due_at = $assignment->next
                ? CarbonImmutable::parse($assignment->starts_at, 'UTC')->addHours($index * $assignment->interval_hours)
                : null;
            if ($assignment->due_at && $assignment->snoozed_until) {
                $assignment->due_at = $assignment->due_at->max(CarbonImmutable::parse($assignment->snoozed_until, 'UTC'));
            }
            return $assignment;
        })->all();
    }
}
