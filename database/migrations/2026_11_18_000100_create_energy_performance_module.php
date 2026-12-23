<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateEnergyPerformanceModule extends Migration
{
    public function up()
    {
        foreach (['modenadisable', 'modpageload'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'energyperformance')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->unsignedInteger('energyperformance')->default($table === 'modenadisable' ? 1 : 0);
                });
            }
        }
        Schema::create('energy_enpis', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->string('name', 190);
            $t->string('site', 190);
            $t->string('boundary', 500);
            $t->string('department', 190)->nullable();
            $t->string('energy_source', 80);
            $t->string('energy_unit', 30);
            $t->string('activity_name', 100)->nullable();
            $t->string('activity_unit', 30)->nullable();
            $t->string('frequency', 20);
            $t->string('direction', 10);
            $t->decimal('target_percent', 8, 3)->default(0);
            $t->unsignedInteger('owner_id')->index();
            $t->unsignedInteger('reviewer_id')->index();
            $t->unsignedInteger('approver_id')->index();
            $t->text('measurement_plan');
            $t->text('static_factors')->nullable();
            $t->date('next_review_date')->nullable()->index();
            $t->string('status', 20)->default('Active')->index();
            $t->unsignedInteger('created_by');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('energy_baselines', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('enpi_id')->index();
            $t->string('name', 190);
            $t->date('period_start');
            $t->date('period_end');
            $t->date('effective_from')->index();
            $t->string('method', 20);
            $t->decimal('coefficient', 24, 8);
            $t->decimal('intercept', 24, 8)->default(0);
            $t->decimal('activity_min', 24, 8)->nullable();
            $t->decimal('activity_max', 24, 8)->nullable();
            $t->decimal('r_squared', 8, 6)->nullable();
            $t->text('basis');
            $t->text('adjustment_reason')->nullable();
            $t->string('evidence', 500);
            $t->string('status', 20)->default('Draft')->index();
            $t->unsignedInteger('created_by');
            $t->string('created_guard', 10)->default('user');
            $t->unsignedInteger('reviewer_id')->index();
            $t->unsignedInteger('approver_id')->index();
            $t->unsignedInteger('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->unsignedInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['enpi_id', 'status', 'effective_from']);
        });
        Schema::create('energy_devices', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('enpi_id')->index();
            $t->string('name', 190);
            $t->string('token_hash', 64)->unique();
            $t->unsignedInteger('created_by');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
        Schema::create('energy_readings', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('enpi_id')->index();
            $t->unsignedBigInteger('baseline_id')->nullable()->index();
            $t->string('baseline_method', 20)->nullable();
            $t->date('period_start');
            $t->date('period_end')->index();
            $t->decimal('energy', 24, 8);
            $t->decimal('activity', 24, 8)->nullable();
            $t->decimal('expected_energy', 24, 8)->nullable();
            $t->decimal('target_percent', 8, 3);
            $t->string('direction', 10);
            $t->string('comparability', 40);
            $t->string('quality', 20);
            $t->string('evidence', 500);
            $t->text('notes')->nullable();
            $t->string('status', 20)->default('Provisional')->index();
            $t->unsignedInteger('created_by')->nullable();
            $t->string('created_guard', 10)->default('user');
            $t->unsignedInteger('verified_by')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->unsignedBigInteger('device_id')->nullable();
            $t->string('external_id', 100)->nullable();
            $t->timestamp('received_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['enpi_id', 'period_start', 'period_end'], 'energy_readings_period_index');
            $t->unique(['device_id', 'external_id'], 'energy_device_event_unique');
        });
        Schema::create('energy_events', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('enpi_id')->index();
            $t->string('subject_type', 20);
            $t->unsignedBigInteger('subject_id');
            $t->string('action', 40);
            $t->string('actor_type', 20);
            $t->unsignedInteger('actor_id')->nullable();
            $t->text('details');
            $t->timestamp('created_at');
        });
    }
    public function down()
    {
        foreach (['energy_enpis', 'energy_baselines', 'energy_readings', 'energy_devices', 'energy_events'] as $table) {
            if (Schema::hasTable($table) && \Illuminate\Support\Facades\DB::table($table)->exists()) {
                throw new RuntimeException('Export and retain Energy Performance records before rollback.');
            }
        }
        foreach (['energy_events', 'energy_readings', 'energy_devices', 'energy_baselines', 'energy_enpis'] as $table) {
            Schema::dropIfExists($table);
        }
        foreach (['modenadisable', 'modpageload'] as $table) {
            if (Schema::hasColumn($table, 'energyperformance')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('energyperformance');
                });
            }
        }
    }
}
