<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSignificanceAndLinksToContextIssues extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('context_issues', 'significance')) {
            Schema::table('context_issues', function (Blueprint $table) {
                $table->string('significance', 6)->nullable();
            });
        }

        $this->prepareLinks('context_issue_risks', 'risk_id', 'risks');
        $this->prepareLinks('context_issue_opportunities', 'opportunity_id', 'opportunity');
    }

    private function prepareLinks(string $tableName, string $targetKey, string $targetTable): void
    {
        if (!Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($targetKey) {
                $table->unsignedBigInteger('issue_id');
                $table->unsignedBigInteger($targetKey);
                $table->primary(['issue_id', $targetKey]);
            });

            return;
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        // MySQL can commit the table and its first foreign key even when the next key fails.
        $prefix = $connection->getTablePrefix();
        $constraints = $connection->selectFromWriteConnection(
            'SELECT DISTINCT CONSTRAINT_NAME AS constraint_name FROM information_schema.KEY_COLUMN_USAGE'
            .' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_SCHEMA = DATABASE()'
            .' AND ((COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?) OR (COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?))',
            [$prefix.$tableName, 'issue_id', $prefix.'context_issues', $targetKey, $prefix.$targetTable]
        );

        foreach ($constraints as $constraint) {
            Schema::table($tableName, function (Blueprint $table) use ($constraint) {
                $table->dropForeign($constraint->constraint_name);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('context_issue_opportunities');
        Schema::dropIfExists('context_issue_risks');
        Schema::table('context_issues', function (Blueprint $table) {
            $table->dropColumn('significance');
        });
    }
}
