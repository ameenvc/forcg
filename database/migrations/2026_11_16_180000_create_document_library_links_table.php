<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentLibraryLinksTable extends Migration
{
    public function up(){Schema::create('document_library_links',function(Blueprint $table){$table->bigIncrements('id');$table->unsignedBigInteger('masterdoc_id')->index();$table->string('root_key',100);$table->text('path');$table->char('path_key',64);$table->unsignedBigInteger('linked_by')->nullable();$table->timestamps();$table->unique(['masterdoc_id','path_key']);});}
    public function down(){Schema::dropIfExists('document_library_links');}
}
