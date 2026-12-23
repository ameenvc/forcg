<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddScheduledCourseDelivery extends Migration
{
    public function up()
    {
        Schema::create('course_delivery_assignments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('interval_hours');
            $table->dateTime('starts_at');
            $table->dateTime('snoozed_until')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
            $table->index('course_id');
        });
        Schema::table('course_heading_contents', function (Blueprint $table) {
            $table->string('h5p_url', 500)->nullable();
        });
    }

    public function down()
    {
        Schema::table('course_heading_contents', function (Blueprint $table) {
            $table->dropColumn('h5p_url');
        });
        Schema::dropIfExists('course_delivery_assignments');
    }
}
