<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddObligationReferenceToEnviaspects extends Migration
{
    public function up()
    {
        Schema::table('enviaspects', function (Blueprint $table) {
            $table->text('obligation_reference')->nullable();
        });
    }

    public function down()
    {
        Schema::table('enviaspects', function (Blueprint $table) {
            $table->dropColumn('obligation_reference');
        });
    }
}
