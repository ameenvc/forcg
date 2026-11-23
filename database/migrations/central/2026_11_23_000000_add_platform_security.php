<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddPlatformSecurity extends Migration
{
    public function up()
    {
        Schema::connection(config('tenancy.central_connection'))->table('super_admins', function (Blueprint $table) {
            $table->string('platform_role', 20)->default('read_only');
            $table->boolean('platform_enabled')->default(true);
            $table->unsignedInteger('security_version')->default(1);
            $table->text('mfa_secret')->nullable();
            $table->text('mfa_recovery_hashes')->nullable();
            $table->timestamp('mfa_confirmed_at')->nullable();
            $table->unsignedBigInteger('mfa_last_counter')->nullable();
        });
        // Existing platform administrators already had all platform privileges.
        DB::connection(config('tenancy.central_connection'))->table('super_admins')->update(['platform_role' => 'owner']);
        Schema::connection(config('tenancy.central_connection'))->create('saas_security_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->unsignedBigInteger('subject_id')->nullable()->index();
            $table->string('event', 70);
            $table->string('ip', 45)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down()
    {
        $schema = Schema::connection(config('tenancy.central_connection'));
        $schema->dropIfExists('saas_security_events');
        $schema->table('super_admins', function (Blueprint $table) {
            $table->dropColumn(['platform_role', 'platform_enabled', 'security_version', 'mfa_secret', 'mfa_recovery_hashes', 'mfa_confirmed_at', 'mfa_last_counter']);
        });
    }
}
