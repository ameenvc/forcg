<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddObjectiveMeasurementMethods extends Migration
{
 public function up(){Schema::table('objectives',function(Blueprint $t){$t->text('measurement_config')->nullable();});Schema::table('objreport',function(Blueprint $t){$t->text('measurement_snapshot')->nullable();$t->index(['Oid','slno'],'objective_report_record_lookup');});}
 public function down(){if(Schema::hasColumn('objectives','target_nature')&&\Illuminate\Support\Facades\DB::table('objectives')->whereIn('target_nature',['range','milestone','yes_no'])->exists())throw new \RuntimeException('Measurement methods are in use. Export and convert those definitions before rollback.');Schema::table('objreport',function(Blueprint $t){$t->dropIndex('objective_report_record_lookup');$t->dropColumn('measurement_snapshot');});Schema::table('objectives',function(Blueprint $t){$t->dropColumn('measurement_config');});}
}
