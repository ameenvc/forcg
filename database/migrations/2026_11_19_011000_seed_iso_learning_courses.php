<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class SeedIsoLearningCourses extends Migration
{
    public function up()
    {
        $awareness = require database_path('data/iso_awareness_lessons.php');
        $awareness = array_map(function (array $lesson) {
            return [
                $lesson['topic'] . ': ' . $lesson['title'],
                $lesson['body'] . "\n\nKnowledge check: " . $lesson['question'],
                $lesson['choices'][$lesson['answer']] . ' — ' . $lesson['feedback'],
            ];
        }, array_values($awareness));

        DB::transaction(function () use ($awareness) {
            $this->addCourse('ISO Management Systems Awareness', 'ISO awareness lessons', $awareness);
            $this->addCourse('ISO Internal Auditor Foundations', 'Internal auditor foundations lessons', [
                [
                    'Plan an internal audit',
                    "Set the objective and scope before arranging interviews. Identify the criteria you will compare evidence against, such as your organization's approved processes and the management system requirements relevant to the audit. Check that the team has suitable competence and can audit impartially.\n\nPractice: You are auditing how a site controls procedure revisions. Write an objective, set a boundary for the sample, and name two criteria.",
                    'An example objective is to assess whether staff can identify and use approved revisions. Limit the sample to one site and one recent revision cycle. Use the document control procedure and applicable document-control requirements as criteria.',
                ],
                [
                    'Collect and verify audit evidence',
                    "Use open questions to learn how work is performed. Compare explanations with available records and observed practice. Sample across relevant dates or shifts where practical, and record what was and was not sampled. Treat disagreement as a signal to look for more evidence.\n\nPractice: An operator says every shift follows the latest instruction. What would you check?",
                    'Compare the instruction available at the workstation with the controlled revision and sample records or observations from more than one shift where practical.',
                ],
                [
                    'Write a traceable audit finding',
                    "Link the finding to the applicable criterion and record the evidence precisely enough that the process owner can verify it. Distinguish an observed condition from a suspected cause. Give the auditee a chance to clarify the facts before finalizing the report.\n\nPractice: Two of five sampled workstations used superseded printed instructions. What belongs in the finding?",
                    'State the relevant revision-control requirement, the sample size, where the two copies were found, and the revisions compared. Leave the cause open for investigation.',
                ],
                [
                    'Follow up corrective action',
                    "Agree who will address the finding and when follow-up is due. Distinguish immediate correction from action that addresses the cause. Check whether the action was implemented and obtain evidence that it works before closing the finding under your audit procedure.\n\nPractice: The process owner replaced two obsolete printouts. What evidence could show sustained improvement?",
                    'Sample workstations after another revision cycle to see whether old copies were removed and staff can find the current instructions.',
                ],
            ]);
        });
    }

    private function addCourse(string $title, string $heading, array $lessons): void
    {
        if (DB::table('courses')->where('name', $title)->exists()) {
            return;
        }

        $now = now();
        $duration = 180 * count($lessons);
        $timestamps = ['created_at' => $now, 'updated_at' => $now];
        $course = DB::table('courses')->insertGetId([
            'name' => $title, 'published' => true, 'duration' => $duration,
        ] + $timestamps);
        $section = DB::table('course_headings')->insertGetId([
            'courses_id' => $course, 'heading' => $heading, 'duration' => $duration,
        ] + $timestamps);
        foreach ($lessons as [$name, $text, $answer]) {
            DB::table('course_heading_contents')->insert([
                'course_headings_id' => $section, 'name' => $name, 'duration' => 180,
                'rich_text' => '<p>' . nl2br(e($text)) . '</p><details><summary>Example answer</summary><p>' . e($answer) . '</p></details>',
            ] + $timestamps);
        }
    }

    public function down()
    {
        // Published training and any learner activity are retained on rollback.
    }
}
