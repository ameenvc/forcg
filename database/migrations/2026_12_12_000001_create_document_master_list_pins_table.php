<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentMasterListPinsTable extends Migration
{
    public function up()
    {
        Schema::create('document_master_list_pins', function (Blueprint $table) {
            $table->string('account_type', 10);
            $table->unsignedBigInteger('account_id');
            $table->text('pins');
            $table->primary(['account_type', 'account_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_master_list_pins');
    }
}
