<?php

namespace App\Console\Commands;

use App\EmailNotification;
use App\Mail\RequestEvaluation;
use App\Services\ModuleReminderDelivery;
use App\Services\VendorEvaluationReminder;
use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendMailForRemindToEvaluateVendorCommand extends Command
{
    protected $signature = 'send-mail:remind-evaluate-vendor';
    protected $description = 'Remind assigned reviewers about pending vendor evaluations';

    public function handle(VendorEvaluationReminder $reminders, ModuleReminderDelivery $delivery)
    {
        if (!isModuleEnabled('vendormanagement')) return 0;
        if (!\Illuminate\Support\Facades\Schema::hasTable('module_notification_deliveries')) {
            $this->warn('Apply the module workflow migration before sending vendor reminders.');
            return 0;
        }

        $notification = EmailNotification::where('module', 'vendormanagement')
            ->where('item', VendorEvaluationReminder::ITEM)->where('is_blocked', false)->first();
        if (!$notification) return 0;

        $days = $notification->reminderIntervalDays();
        $cutoff = now()->subDays($days);

        if ($reminders->tracked()) {
            $reminders->activeCycles()->where('cycle.requested_at', '<=', $cutoff)->chunkById(100, function ($cycles) use ($reminders, $delivery, $days) {
                $submitted = DB::table('vendor_cycle_submissions')->whereIn('cycle_id', $cycles->pluck('id'))->get()->groupBy('cycle_id');
                foreach ($cycles as $cycle) {
                    $pending = $reminders->pendingRoles($cycle, $submitted->get($cycle->id, collect())->pluck('role')->all());
                    $this->queue($delivery, $pending, $cycle->id, 'cycle-evaluation', $cycle->vendor_id, $cycle->vendor_name, $days, $cycle->due_date);
                }
            }, 'cycle.id', 'id');
        }

        $reminders->pendingLegacy()->where('evaluation_requested_time', '<=', $cutoff)->chunkById(100, function ($vendors) use ($reminders, $delivery, $days) {
            foreach ($vendors as $vendor) {
                $this->queue($delivery, $reminders->pendingRoles($vendor), $vendor->id, $reminders->legacyKind($vendor), $vendor->id, $vendor->vendor_name, $days);
            }
        });
        return 0;
    }

    private function queue(ModuleReminderDelivery $delivery, array $pending, int $recordId, string $kind, int $vendorId, string $name, int $days, $due = null): void
    {
        $users = User::whereIn('id', array_keys($pending))->where('approved', true)->where('is_email_verified', true)->get();
        foreach ($users as $user) {
            $delivery->queue('vendor', $recordId, $kind, $user->email, new RequestEvaluation([
                'name' => $user->name, 'vendor_id' => $vendorId, 'vendor_name' => $name,
                'cycle_due_date' => $due, 'reminder' => true,
                'evaluation_links' => $kind === 'cycle-evaluation' ? VendorEvaluationReminder::roleLinks($recordId, $pending[$user->id]) : [],
                'action_url' => route('vendor.detail', $vendorId),
                'action_label' => 'Open vendor record',
            ]), $days);
        }
    }
}
