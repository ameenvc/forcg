<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVendorExternalIdentity extends Migration
{
    public function up()
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->string('vendor_account_number', 80)->nullable();
            $table->string('vendor_legal_entity', 80)->nullable();
            $table->unique(['vendor_legal_entity', 'vendor_account_number'], 'vendor_external_identity_unique');
        });
    }

    public function down()
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->dropUnique('vendor_external_identity_unique');
            $table->dropColumn(['vendor_account_number', 'vendor_legal_entity']);
        });
    }
}
