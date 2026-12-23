<?php

use App\Services\PermanentModuleReferences;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class BackfillWorkflowReferences extends Migration
{
    public function up()
    {
        foreach (['opportunity', 'corrective', 'complaint'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'legacy_reference')) {
                Schema::table($table, function (Blueprint $schema) {
                    $schema->string('legacy_reference', 255)->nullable();
                });
            }
        }

        app(PermanentModuleReferences::class)->backfillWorkflowReferences();
    }

    public function down()
    {
        // Retain the permanent references and historical aliases after rollback.
    }
}
