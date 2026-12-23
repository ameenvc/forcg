<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateDocumentFolderColoursTable extends Migration
{
 public function up(){Schema::create('document_folder_colours',function(Blueprint $table){$table->bigIncrements('id');$table->string('root_key',100);$table->text('path');$table->string('path_key',64)->unique();$table->string('colour',20);$table->string('updated_by',160)->nullable();$table->timestamps();});}
 public function down(){Schema::dropIfExists('document_folder_colours');}
}
