<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLinkedinConnections extends Migration
{
    public function up()
    {
        Schema::create('linkedin_connections', function (Blueprint $table) {
            $table->string('guard', 8);
            $table->unsignedBigInteger('account_id');
            $table->string('subject', 191);
            $table->string('display_name', 191)->nullable();
            $table->text('access_token');
            $table->timestamp('expires_at');
            $table->primary(['guard', 'account_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('linkedin_connections');
    }
}
