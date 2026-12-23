<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddDepartmentSamplesToGovernanceGenerations extends Migration
{
 public function up(){Schema::table('governance_generations',function(Blueprint $t){$t->string('sample_key',80)->nullable();$t->unsignedBigInteger('department_key')->nullable();$t->unique(['sample_key','department_key'],'governance_sample_department_unique');});}
 public function down(){Schema::table('governance_generations',function(Blueprint $t){$t->dropUnique('governance_sample_department_unique');$t->dropColumn(['sample_key','department_key']);});}
}
