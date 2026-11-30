<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTenantModules extends Migration
{
    public function up()
    {
        $schema = Schema::connection(config('tenancy.central_connection'));
        $schema->table('saas_tenants', function (Blueprint $table) {
            // Null preserves legacy company settings until an explicit selection is saved.
            $table->text('enabled_modules')->nullable();
        });
        $schema->create('saas_plan_modules', function (Blueprint $table) {
            $table->string('plan', 50)->primary();
            $table->text('modules');
            $table->timestamps();
        });
    }

    public function down()
    {
        $schema = Schema::connection(config('tenancy.central_connection'));
        $schema->dropIfExists('saas_plan_modules');
        $schema->table('saas_tenants', function (Blueprint $table) { $table->dropColumn('enabled_modules'); });
    }
}
