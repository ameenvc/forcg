<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddDocumentAuthorReviewExceptions extends Migration
{
 public function up(){Schema::table('governance_generations',function(Blueprint $table){$table->boolean('author_review_allowed')->default(false);$table->text('author_review_reason')->nullable();$table->string('author_review_authorized_by')->nullable();$table->timestamp('author_review_authorized_at')->nullable();});}
 public function down(){Schema::table('governance_generations',function(Blueprint $table){$table->dropColumn(['author_review_allowed','author_review_reason','author_review_authorized_by','author_review_authorized_at']);});}
}
