<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class EnableEnergyManagementByDefault extends Migration
{
    public function up()
    {
        DB::table('modenadisable')->where('id', 1)->where('energyperformance', 0)
            ->update(['energyperformance' => 1]);
    }

    public function down()
    {
        // The current setting may reflect a later Super Admin decision.
    }
}
