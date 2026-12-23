<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateMicrolearningTables extends Migration
{
    public function up()
    {
        Schema::create('micro_lessons', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title', 120);
            $table->string('topic', 60);
            $table->string('summary', 240);
            $table->text('body');
            $table->unsignedTinyInteger('minutes');
            $table->string('question', 255);
            $table->text('choices');
            $table->unsignedTinyInteger('answer');
            $table->string('feedback', 255);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('micro_lesson_progress', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('lesson_id');
            $table->string('account_type', 12);
            $table->unsignedBigInteger('account_id');
            $table->boolean('bookmarked')->default(false);
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->unique(['lesson_id', 'account_type', 'account_id'], 'micro_lesson_account_unique');
            $table->index(['account_type', 'account_id'], 'micro_lesson_account_index');
            $table->foreign('lesson_id')->references('id')->on('micro_lessons')->onDelete('cascade');
        });

        $now = now();
        DB::table('micro_lessons')->insert([
            [
                'title' => 'Find the current procedure',
                'topic' => 'Document management',
                'summary' => 'Check that a procedure is current before putting it into practice.',
                'body' => "Start in the Governance Hub or your team’s controlled document register. Search using the document number or title.\n\nCheck the revision and approval status in the register. A printout or a file from an old email may have been superseded. If you cannot verify the revision, ask the document owner before relying on it.",
                'minutes' => 2,
                'question' => 'Where should you verify the current revision before following a procedure?',
                'choices' => json_encode(['The controlled document register', 'The most recent email attachment', 'A printed copy on a noticeboard']),
                'answer' => 0,
                'feedback' => 'The controlled register identifies the approved revision and its status.',
                'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'title' => 'Write an observation others can act on',
                'topic' => 'Audit and improvement',
                'summary' => 'Turn an observation into a clear, traceable record.',
                'body' => "Record what you observed, where it happened and when. Include the available evidence and the requirement it relates to.\n\nSeparate facts from assumptions. If a cause has not been verified, leave it open for investigation. Clear observations make follow-up and corrective action easier.",
                'minutes' => 3,
                'question' => 'What belongs in the initial observation?',
                'choices' => json_encode(['A guess about who caused the issue', 'A factual description with time, place and evidence', 'Only the proposed corrective action']),
                'answer' => 1,
                'feedback' => 'A factual description gives the reviewer enough information to verify the observation and investigate.',
                'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $starterLessons = require database_path('data/iso_awareness_lessons.php');
        $rows = array_map(function (array $lesson) use ($now) {
            $lesson['choices'] = json_encode($lesson['choices']);
            return $lesson + ['published_at' => $now, 'created_at' => $now, 'updated_at' => $now];
        }, array_values($starterLessons));
        DB::table('micro_lessons')->insert($rows);
    }

    public function down()
    {
        Schema::dropIfExists('micro_lesson_progress');
        Schema::dropIfExists('micro_lessons');
    }
}
