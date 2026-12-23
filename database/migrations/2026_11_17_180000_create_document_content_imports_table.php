<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateDocumentContentImportsTable extends Migration
{
 public function up(){Schema::create('document_content_imports',function(Blueprint $t){$t->uuid('id')->primary();$t->unsignedBigInteger('draft_id')->index();$t->unsignedBigInteger('hub_id')->nullable()->index();$t->unsignedBigInteger('uploaded_by');$t->string('actor_guard',10);$t->string('original_name');$t->string('stored_path');$t->string('mime',150);$t->unsignedBigInteger('size');$t->string('sha256',64);$t->string('status',30)->default('review');$t->longText('recognition');$t->string('record_version',64);$t->timestamp('applied_at')->nullable();$t->timestamps();});}
 public function down(){Schema::dropIfExists('document_content_imports');/* Uploaded originals are intentionally retained on rollback. */}
}
