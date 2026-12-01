<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSaasReadinessChecks extends Migration
{
    public function up()
    {
        Schema::connection(config('tenancy.central_connection'))->create('saas_readiness_checks', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->primary();
            $table->unsignedBigInteger('operation_id')->nullable();
            $table->string('hostname');
            $table->string('hosting_node', 63);
            $table->string('fingerprint', 64);
            $table->string('status', 30);
            foreach (['dns', 'https', 'app'] as $part) {
                $table->string($part . '_status', 30)->default('not_checked');
                $table->string($part . '_message', 500)->nullable();
            }
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::connection(config('tenancy.central_connection'))->dropIfExists('saas_readiness_checks');
    }
}
