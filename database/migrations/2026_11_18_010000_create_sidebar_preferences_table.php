<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateSidebarPreferencesTable extends Migration
{
    public function up()
    {
        Schema::create('sidebar_preferences', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->string('actor_type', 10);
            $t->unsignedInteger('actor_id');
            $t->longText('preferences');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['actor_type', 'actor_id']);
        });
    }
    public function down()
    {
        Schema::dropIfExists('sidebar_preferences');
    }
}
