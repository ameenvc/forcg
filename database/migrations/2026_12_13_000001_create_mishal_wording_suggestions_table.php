<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMishalWordingSuggestionsTable extends Migration
{
    public function up()
    {
        Schema::create('mishal_wording_suggestions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('phrase', 150);
            $table->char('phrase_hash', 64)->unique();
            $table->string('destination', 100);
            $table->string('operation', 16);
            $table->string('status', 16)->default('pending')->index();
            $table->string('submitted_by_type', 8);
            $table->unsignedBigInteger('submitted_by');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('mishal_wording_suggestions');
    }
}
