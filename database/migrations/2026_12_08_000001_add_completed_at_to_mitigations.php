<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCompletedAtToMitigations extends Migration
{
    public function up()
    {
        Schema::table('mitigations', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable()->index();
        });
    }

    public function down()
    {
        Schema::table('mitigations', function (Blueprint $table) {
            $table->dropIndex(['completed_at']);
            $table->dropColumn('completed_at');
        });
    }
}
