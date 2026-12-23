<?php

use App\Services\PermanentModuleReferences;
use Illuminate\Database\Migrations\Migration;

class InitializeWorkflowReferenceSequences extends Migration
{
    public function up()
    {
        app(PermanentModuleReferences::class)->initializeWorkflowSequences();
    }

    public function down()
    {
        // Retain allocated references and sequence counters during rollback.
    }
}
