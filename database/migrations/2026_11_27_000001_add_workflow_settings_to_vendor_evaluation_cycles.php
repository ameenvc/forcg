<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWorkflowSettingsToVendorEvaluationCycles extends Migration
{
    public function up()
    {
        Schema::table('vendor_evaluation_cycles', function (Blueprint $table) {
            $table->string('rubric_type', 15)->nullable();
            $table->text('workflow_reason')->nullable();
        });
    }

    public function down()
    {
        Schema::table('vendor_evaluation_cycles', function (Blueprint $table) {
            $table->dropColumn(['rubric_type', 'workflow_reason']);
        });
    }
}
