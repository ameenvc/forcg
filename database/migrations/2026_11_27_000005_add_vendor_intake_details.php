<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVendorIntakeDetails extends Migration
{
    public function up()
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->string('contact_name', 150)->nullable();
            $table->string('prior_approval_reference', 150)->nullable();
            $table->string('trial_order_reference', 150)->nullable();
        });
    }

    public function down()
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->dropColumn(['contact_name', 'prior_approval_reference', 'trial_order_reference']);
        });
    }
}
