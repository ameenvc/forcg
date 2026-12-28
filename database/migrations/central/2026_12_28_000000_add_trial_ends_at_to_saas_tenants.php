<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTrialEndsAtToSaasTenants extends Migration
{
    public function up()
    {
        $schema = Schema::connection(config('tenancy.central_connection'));
        if (!$schema->hasColumn('saas_tenants', 'trial_ends_at')) {
            $schema->table('saas_tenants', function (Blueprint $table) {
                // Optional, informational trial end date. Expiry never suspends a workspace automatically.
                $table->date('trial_ends_at')->nullable();
            });
        }
    }

    public function down()
    {
        $schema = Schema::connection(config('tenancy.central_connection'));
        if ($schema->hasColumn('saas_tenants', 'trial_ends_at')) {
            $schema->table('saas_tenants', function (Blueprint $table) { $table->dropColumn('trial_ends_at'); });
        }
    }
}
