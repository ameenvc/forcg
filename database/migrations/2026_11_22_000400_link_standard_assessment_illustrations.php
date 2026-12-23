<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LinkStandardAssessmentIllustrations extends Migration
{
    public function up()
    {
        $targets = [
            'ohsrisk' => ['risk', 'standard_hazards'],
            'enviaspects' => ['aspect', 'standard_environmental_aspects'],
        ];

        $illustrations = [];

        foreach ($targets as [$module, $catalog]) {
            $key = 'assessment_illustrations.' . $module;
            $examples = config($key);

            if (!is_array($examples)) {
                throw new \RuntimeException(
                    "Expected an array for config key [{$key}] in config/assessment_illustrations.php."
                );
            }

            $illustrations[$module] = $examples;
        }

        foreach ($targets as $tableName => [$module, $catalog]) {
            if (!Schema::hasColumn($tableName, 'standard_visual')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('standard_visual', 30)->nullable();
                });
            }

            foreach ($illustrations[$module] as $code => $example) {
                DB::table($catalog)->updateOrInsert(
                    ['code' => $code],
                    ['name' => $example['name']]
                );
            }
        }
    }

    public function down()
    {
        foreach (['ohsrisk', 'enviaspects'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('standard_visual');
            });
        }
    }
}
