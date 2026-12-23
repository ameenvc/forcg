<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AddPermanentModuleReferences extends Migration
{
    public function up(){
        if(!Schema::hasTable('module_reference_sequences'))Schema::create('module_reference_sequences',function(Blueprint $table){$table->string('module',24)->primary();$table->unsignedBigInteger('last_number')->default(0);$table->boolean('ready')->default(false);});
        foreach(['risks','mitigations','objectives'] as $name)if(Schema::hasTable($name)&&!Schema::hasColumn($name,'legacy_reference'))Schema::table($name,function(Blueprint $table){$table->string('legacy_reference',255)->nullable()->index();});
        if(Schema::hasTable('objectives')&&!Schema::hasColumn('objectives','objective_reference'))Schema::table('objectives',function(Blueprint $table){$table->string('objective_reference',40)->nullable()->index();});
        DB::transaction(function(){app(\App\Services\PermanentModuleReferences::class)->backfill();});
        foreach([['risks','grp_id','permanent_risk_reference_unique'],['mitigations','action_id','permanent_action_reference_unique']] as $index){if(!Schema::hasTable($index[0]))continue;$indexes=array_map('strtolower',array_column(Schema::getIndexes($index[0]),'name'));if(!in_array(strtolower($index[2]),$indexes,true))Schema::table($index[0],function(Blueprint $table)use($index){$table->unique($index[1],$index[2]);});}
    }
    public function down(){throw new \RuntimeException('Permanent references must not be renumbered by rollback. Restore a reviewed database backup if reversal is necessary.');}
}
