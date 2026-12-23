<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLinkedinPostAttempts extends Migration
{
    public function up()
    {
        Schema::create('linkedin_post_attempts', function (Blueprint $table) {
            $table->string('guard', 8);
            $table->unsignedBigInteger('account_id');
            $table->uuid('attempt');
            $table->string('status', 16);
            $table->string('post_urn', 191)->nullable();
            $table->timestamps();
            $table->primary(['guard', 'account_id', 'attempt']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('linkedin_post_attempts');
    }
}
