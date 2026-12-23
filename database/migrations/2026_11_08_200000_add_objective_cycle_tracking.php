<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AddObjectiveCycleTracking extends Migration
{
    public function up()
    {
        if(!Schema::hasTable('objectives'))return;
        foreach(['objective_series_key','objective_cycle_year','objective_lifecycle','objective_carry_forward','objective_carry_note'] as $name){
            if(Schema::hasColumn('objectives',$name))continue;
            Schema::table('objectives',function(Blueprint $table)use($name){
                if($name==='objective_series_key')$table->string($name,36)->nullable()->index();
                elseif($name==='objective_cycle_year'){$table->unsignedSmallInteger($name)->nullable();$table->unique(['objective_series_key','objective_cycle_year'],'objective_series_cycle_unique');}
                elseif($name==='objective_lifecycle')$table->string($name,20)->default('open');
                elseif($name==='objective_carry_forward')$table->boolean($name)->default(false);
                else $table->string($name,500)->nullable();
            });
        }
        // Link only explicit, valid same-department parent chains. Never compare objective names.
        $columns=['Oid','department','objective_series_key'];if(Schema::hasColumn('objectives','parents_id'))$columns[]='parents_id';
        $rows=DB::table('objectives')->get($columns)->keyBy('Oid');$keys=[];
        foreach($rows as $row){
            if($row->objective_series_key)continue;
            $node=$row;$seen=[];$cycle=false;
            while(!empty($node->parents_id)){
                if(isset($seen[$node->Oid])){$cycle=true;break;}$seen[$node->Oid]=true;
                $parent=$rows->get($node->parents_id);
                if(!$parent || (string)$parent->department!==(string)$row->department)break;
                $node=$parent;
            }
            $root=$cycle?$row->Oid:$node->Oid;
            $key=$rows->get($root)->objective_series_key ?: ($keys[$root]??(string)Str::uuid());$keys[$root]=$key;
            DB::table('objectives')->where('Oid',$row->Oid)->whereNull('objective_series_key')->update(['objective_series_key'=>$key]);
        }
        // Dates and cycle years are deliberately not rewritten by this migration.
    }

    public function down()
    {
        if(!Schema::hasTable('objectives'))return;
        if(DB::table('objectives')->whereNotNull('objective_cycle_year')->orWhere('objective_lifecycle','<>','open')->orWhere('objective_carry_forward',true)->orWhereNotNull('objective_series_key')->exists())throw new RuntimeException('Cycle metadata exists. Export and reconcile it before rolling back.');
        Schema::table('objectives',function(Blueprint $table){$table->dropColumn(['objective_series_key','objective_cycle_year','objective_lifecycle','objective_carry_forward','objective_carry_note']);});
    }
}
