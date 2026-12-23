<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateStandardHazards extends Migration
{
    public function up()
    {
        Schema::create('standard_hazards', function (Blueprint $table) {
            $table->string('code', 30)->primary();
            $table->string('name', 190)->unique();
        });

        DB::table('standard_hazards')->insert([
            ['code' => 'height', 'name' => 'Fall from height on a ladder or elevated platform'],
            ['code' => 'traffic', 'name' => 'Forklift and pedestrian interaction'],
            ['code' => 'spill', 'name' => 'Chemical spill during storage or handling'],
            ['code' => 'machinery', 'name' => 'Contact with moving parts or pinch points'],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('standard_hazards');
    }
}
