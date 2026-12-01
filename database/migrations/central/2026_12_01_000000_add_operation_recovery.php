<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOperationRecovery extends Migration
{
    public function up()
    {
        $schema = Schema::connection(config('tenancy.central_connection'));
        $schema->table('saas_tenants', function (Blueprint $table) {
            $table->string('provisioning_step', 40)->nullable();
            $table->string('provisioning_database')->nullable();
            $table->string('provisioning_node', 63)->nullable();
            $table->string('provisioning_token', 64)->nullable();
        });
        $schema->table('saas_operations', function (Blueprint $table) {
            $table->string('step', 40)->nullable();
            $table->timestamp('heartbeat_at')->nullable();
        });
    }

    public function down()
    {
        $schema = Schema::connection(config('tenancy.central_connection'));
        $schema->table('saas_operations', function (Blueprint $table) { $table->dropColumn(['step', 'heartbeat_at']); });
        $schema->table('saas_tenants', function (Blueprint $table) { $table->dropColumn(['provisioning_step', 'provisioning_database', 'provisioning_node', 'provisioning_token']); });
    }
}
