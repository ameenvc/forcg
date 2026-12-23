<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeAvatarBadges extends Migration
{
    public function up()
    {
        Schema::create('employee_avatar_badges', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('badge', 32);
            $table->date('valid_until')->nullable();
            $table->primary(['user_id', 'badge']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_avatar_badges');
    }
}
