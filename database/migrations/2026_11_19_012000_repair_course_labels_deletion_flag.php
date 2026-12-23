<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RepairCourseLabelsDeletionFlag extends Migration
{
    public function up()
    {
        if (Schema::hasTable('course_labels') && !Schema::hasColumn('course_labels', 'is_deleted')) {
            Schema::table('course_labels', function (Blueprint $table) {
                $table->boolean('is_deleted')->default(false);
            });
        }
    }

    public function down()
    {
        // The original course_labels migration owns this column.
    }
}
