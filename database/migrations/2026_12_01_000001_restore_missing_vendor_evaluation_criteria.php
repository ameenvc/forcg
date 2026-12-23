<?php

use Illuminate\Database\Migrations\Migration;
use App\Services\VendorCriteriaDefaults;

class RestoreMissingVendorEvaluationCriteria extends Migration
{
    public function up()
    {
        app(VendorCriteriaDefaults::class)->restore();
    }

    public function down()
    {
        // Keep any criteria that may already be referenced by an evaluation.
    }
}
