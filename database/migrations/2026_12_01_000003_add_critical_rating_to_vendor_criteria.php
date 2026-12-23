<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCriticalRatingToVendorCriteria extends Migration
{
    public function up()
    {
        Schema::table('vendordetails', function (Blueprint $table) {
            $table->unsignedTinyInteger('critical_min_rating')->nullable();
        });
    }

    public function down()
    {
        Schema::table('vendordetails', function (Blueprint $table) {
            $table->dropColumn('critical_min_rating');
        });
    }
}
