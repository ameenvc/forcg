<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIssuedMetadataToMasterdocsTable extends Migration
{
    public function up()
    {
        Schema::table('masterdocs', function (Blueprint $table) {
            $table->date('effective_date')->nullable();
            $table->string('issued_file_path')->nullable();
            $table->string('issued_file_name')->nullable();
        });
    }

    public function down()
    {
        Schema::table('masterdocs', function (Blueprint $table) {
            $table->dropColumn(['effective_date', 'issued_file_path', 'issued_file_name']);
        });
    }
}
