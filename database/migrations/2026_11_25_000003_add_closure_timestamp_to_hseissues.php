<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddClosureTimestampToHseissues extends Migration
{
    public function up()
    {
        Schema::table('hseissues', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('hseissues', function (Blueprint $table) {
            $table->dropColumn('closed_at');
        });
    }
}
