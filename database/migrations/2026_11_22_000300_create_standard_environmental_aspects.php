<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateStandardEnvironmentalAspects extends Migration
{
    public function up()
    {
        Schema::create('standard_environmental_aspects', function (Blueprint $table) {
            $table->string('code', 30)->primary();
            $table->string('name', 190)->unique();
        });

        DB::table('standard_environmental_aspects')->insert([
            ['code' => 'air', 'name' => 'Air emissions from industrial processes'],
            ['code' => 'water', 'name' => 'Wastewater discharge from operations'],
            ['code' => 'waste', 'name' => 'Industrial waste generation and storage'],
            ['code' => 'energy', 'name' => 'Electricity consumption by production equipment'],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('standard_environmental_aspects');
    }
}
