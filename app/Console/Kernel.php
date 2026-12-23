<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        if (config('tenancy.enabled')) {
            $schedule->command('tenants:process-operations')->everyMinute()
                ->name('tenant-operations-' . config('tenancy.node_id'))->withoutOverlapping(60);
        }
        $tenantTask = function ($command) use ($schedule) {
            return $schedule->command(config('tenancy.enabled')
                ? 'tenants:run ' . $command . ' --all' : $command);
        };
        $tenantCall = function (callable $callback, array $requiredModules = []) {
            return function () use ($callback, $requiredModules) {
                if (!config('tenancy.enabled')) {
                    $callback();
                    return;
                }
                $context = app(\App\Tenancy\TenantContext::class);
                foreach (\App\Tenancy\Tenant::hostedLocally()->where('status', 'active')->get() as $tenant) {
                    if ($requiredModules && !\App\Tenancy\TenantModules::allows($tenant, $requiredModules)) {
                        continue;
                    }
                    try {
                        $context->activate($tenant);
                        $callback();
                    } catch (\Throwable $e) {
                        Log::error('Scheduled tenant task failed for ' . $tenant->slug . ': ' . $e->getMessage());
                    } finally {
                        $context->end();
                    }
                }
            };
        };

        $tenantTask('calibrationstatusupdate:daily')->dailyAt('00:20')->withoutOverlapping();
        $tenantTask('documentreadrequestemailnotification:daily')->daily()->withoutOverlapping();
        $tenantTask('licensepermitsrenewalemailnotification:daily')->daily()->withoutOverlapping();
        $tenantTask('send-mail:audit-delay')->daily()->withoutOverlapping();
        $schedule->call($tenantCall(function () {
            app(\App\Services\Mishal\WeeklyAuditBriefing::class)->run();
        }, ['auditmanagement']))->dailyAt('08:00')->timezone(config('app.timezone'))->name('michael-weekly-audit-briefing')->withoutOverlapping();
        $tenantTask('audit:send-finding-reminders')->hourly()->withoutOverlapping();
        $tenantTask('send-mail:remind-evaluate-vendor')->daily()->withoutOverlapping();
        $tenantTask('standards:refresh')->dailyAt('03:30')->withoutOverlapping();
        $tenantTask('vendor:procurement')->dailyAt('04:00')->withoutOverlapping();
        $tenantTask('vendor:procurement:drafts')->dailyAt('05:00')->withoutOverlapping();
        $tenantTask('vendor:automate')->dailyAt('05:30')->withoutOverlapping();
        $tenantTask('change-risk-status:awaiting-periodic-review')->daily();
        $tenantTask('riskreminderforaddmitigationaction:daily')->daily()->withoutOverlapping();
        $tenantTask('modules:rebuild-registers')->dailyAt('00:05')->withoutOverlapping();
        $tenantTask('objectives:remind-results')->dailyAt('08:00')->withoutOverlapping();
        $schedule->call($tenantCall(function () {
            if (\Illuminate\Support\Facades\Schema::hasTable('module_form_drafts')) {
                \Illuminate\Support\Facades\DB::table('module_form_drafts')
                    ->where('updated_at', '<', now()->subDays(max(1, (int) config('module_workflow.draft_retention_days', 30))))
                    ->delete();
            }
        }))->dailyAt('02:45')->name('module-form-drafts-cleanup')->withoutOverlapping();
        $tenantTask('racmapprovalrequestnotification:daily')->daily()->withoutOverlapping();
        $tenantTask('racmreviewrequestnotification:daily')->daily()->withoutOverlapping();
        $tenantTask('externalcalibrationstatusupdatenotification:daily')->dailyAt('02:00')->withoutOverlapping();
        $tenantTask('internalcalibrationstatusupdatenotification:daily')->dailyAt('02:30')->withoutOverlapping();
        $tenantTask('opportunityissuedueremainder:daily')->dailyAt('01:30')->withoutOverlapping();
        $tenantTask('compliance-review-evaluation-status-update:daily')->dailyAt('00:40');
        $tenantTask('send-corrective-escalation-alert-email:daily')->dailyAt('01:00')->withoutOverlapping();
        $tenantTask('send-customer-complaint-escalation-alert-email:daily')->dailyAt('00:30')->withoutOverlapping();
        $tenantTask('generate-profile-picture-when-null:daily')->dailyAt('01:15');
        $tenantTask('champions:award-quarterly')->hourly()->withoutOverlapping();
        $schedule->call($tenantCall(function () {
            app(\App\Services\MyBoard\StreakLeaderboard::class)->refresh(app(\App\Services\MyBoard\MyBoardService::class));
        }))->name('on-time-streak-leaderboard')->dailyAt('02:15')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        $this->load(__DIR__.'/Commands/Saas');

        require base_path('routes/console.php');
    }
}
