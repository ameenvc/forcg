<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCourseParticipantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->string('email');
            $table->integer('duration');
            $table->integer('progress_percentage');
            $table->float('score', 8, 2)->nullable();
            $table->timestamps();
        });

        // Laravel 11+ creates plain FLOAT/DOUBLE; keep the DOUBLE(8,2) column earlier releases created.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::getConnection()->statement('ALTER TABLE `course_participants` MODIFY `score` DOUBLE(8,2) NULL DEFAULT NULL');
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('course_participants');
    }
}
