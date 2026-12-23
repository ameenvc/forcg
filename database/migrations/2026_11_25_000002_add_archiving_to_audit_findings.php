<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddArchivingToAuditFindings extends Migration
{
    public function up()
    {
        if (Schema::hasTable('issues') && !Schema::hasColumn('issues', 'audit_archived_at')) {
            Schema::table('issues', function (Blueprint $table) {
                $table->timestamp('audit_archived_at')->nullable()->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('issues', 'audit_archived_at')) {
            Schema::table('issues', function (Blueprint $table) {
                $table->dropIndex(['audit_archived_at']);
                $table->dropColumn('audit_archived_at');
            });
        }
    }
}
