<?php

namespace App\Console\Commands;

use App\Http\Controllers\VendorCycleController;
use App\Mail\VendorAutomationNotice;
use App\Services\VendorEvaluationCycles;
use App\Services\VendorProcurementEvidence;
use App\Services\VendorWorkflow;
use App\User;
use App\Vendor;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AutomateVendorWork extends Command
{
    protected $signature = 'vendor:automate';
    protected $description = 'Check procurement feed health, supplier performance, qualifications and due work';

    public function handle(VendorWorkflow $workflow, VendorProcurementEvidence $evidence): int
    {
        if (!config('vendor_automation.enabled') || !Schema::hasTable('vendor_automation_alerts')
            || !isModuleEnabled('vendormanagement')) return 0;

        $checkedAt = now();
        $latest = DB::table('vendor_feed_runs')->orderByDesc('id')->first();
        $healthy = config('vendor_procurement.endpoint') && $latest && $latest->state === 'success'
            && Carbon::parse($latest->created_at)->gte(now()->subHours(config('vendor_automation.feed_max_hours')));
        if (!$healthy) {
            $this->recordAlert('feed', null, 'Feed health', $latest->detail ?? 'The live procurement feed is unavailable or stale.');
        }
        if ($healthy) {
            $previous = DB::table('vendor_feed_runs')->where('state', 'success')->where('id', '<', $latest->id)
                ->orderByDesc('id')->first();
            if ($previous && $previous->row_count >= 20
                && ($latest->row_count > 3 * $previous->row_count || $latest->row_count < $previous->row_count / 3)) {
                $healthy = false;
                $this->recordAlert('feed-volume', null, 'Feed health', 'The latest import volume differs substantially from the previous successful run. Check the source export.');
            }
        }

        $entity = strtoupper(trim((string) config('vendor_automation.legal_entity')));
        Vendor::where('is_deleted', false)->when($entity !== '', function ($query) use ($entity) {
            $query->where('vendor_legal_entity', $entity);
        })->chunkById(100, function ($vendors) use ($workflow, $evidence, $healthy, $entity) {
            $firstApprovals = app(\App\Services\VendorEvaluationSummary::class)->firstApprovalDates($vendors->modelKeys());
            foreach ($vendors as $vendor) {
                if ($workflow->approvalStatus($vendor) !== 'approved') continue;
                $this->qualifications($vendor);
                $cycle = DB::table('vendor_evaluation_cycles')->where('vendor_id', $vendor->id)
                    ->whereNull('superseded_at')->orderByDesc('id')->first();
                $pending = $cycle && !DB::table('vendor_cycle_decisions')->where('cycle_id', $cycle->id)->exists();
                if ($pending) $this->escalate($vendor, $cycle);
                $this->checkPerformance($vendor, $evidence, $pending ? $cycle->id : null);
                if (config('vendor_automation.auto_start') && $entity !== '' && !$pending && isset($firstApprovals[$vendor->id])
                    && $vendor->due_date && Carbon::parse($vendor->due_date)->isBefore(today()->endOfDay())) {
                    $this->start($vendor, $healthy);
                }
            }
        });

        DB::table('vendor_automation_alerts')->whereNull('resolved_at')->where('last_seen', '<', $checkedAt)
            ->update(['resolved_at' => now()]);
        $this->dispatchCycleNotices();
        $this->notifyOwner();
        return 0;
    }

    private function qualifications(Vendor $vendor): void
    {
        $documents = DB::table('vendor_qualification_expiry')->where('vendor_id', $vendor->id)->get()->keyBy('kind');
        foreach (config('vendor_automation.required_qualifications.'.$vendor->vendor_type, []) as $kind) {
            if (!$documents->has($kind)) {
                $this->recordAlert('qualification-missing:'.$vendor->id.':'.$kind, $vendor->id, 'Qualification', strtoupper($kind).' qualification evidence is missing.');
            }
        }
        foreach ($documents as $document) {
            if (Carbon::parse($document->expires_on)->lte(today()->addDays(config('vendor_automation.expiry_notice_days')))) {
                $this->recordAlert('qualification:'.$document->id, $vendor->id, 'Qualification', strtoupper($document->kind).' evidence expires or expired on '.$document->expires_on.'.');
            }
        }
    }

    private function checkPerformance(Vendor $vendor, VendorProcurementEvidence $evidence, ?int $openCycle): void
    {
        $score = $evidence->scorecard($vendor->id, today()->subDays(89)->toDateString(), today()->toDateString());
        $cycleNote = $openCycle ? ' Review this in open cycle #'.$openCycle.'.' : ' Review the supplier scorecard.';
        if ($score['due'] >= config('vendor_automation.minimum_schedules') && $score['due'] - $score['on_time'] >= 2
            && 100 * $score['on_time'] / $score['due'] < config('vendor_automation.minimum_delivery_percent')) {
            $this->recordAlert('delivery:'.$vendor->id, $vendor->id, 'Performance',
                $score['on_time'].' of '.$score['due'].' schedules were on time over the last 90 days.'.$cycleNote);
        }
        $minimumQuantity = config('vendor_automation.minimum_inspected_quantity');
        $eligibleQuality = array_filter($score['quality'], function ($group) use ($minimumQuantity) {
            return $group['inspected'] >= $minimumQuantity;
        });
        $prior = $eligibleQuality
            ? $evidence->scorecard($vendor->id, today()->subDays(179)->toDateString(), today()->subDays(90)->toDateString())
            : ['quality' => []];
        foreach ($eligibleQuality as $unit => $group) {
            $rate = 100 * $group['rejected'] / $group['inspected'];
            $priorGroup = $prior['quality'][$unit] ?? null;
            $rising = $priorGroup && $priorGroup['inspected'] >= $minimumQuantity
                && $rate - 100 * $priorGroup['rejected'] / $priorGroup['inspected'] >= config('vendor_automation.rejection_increase_points');
            if ($rising || $rate > config('vendor_automation.maximum_rejection_percent')) {
                $detail = $rising ? ' The rejection rate rose compared with the preceding 90 days.' : '';
                $this->recordAlert('quality:'.$vendor->id.':'.$unit, $vendor->id, 'Performance',
                    $group['rejected'].' of '.$group['inspected'].' '.$unit.' were rejected over the last 90 days.'.$detail.$cycleNote);
            }
        }
        $types = config('vendor_automation.major_ncr_type_orders');
        if ($types && Schema::hasTable('vendor_ncr_field_values') && isModuleEnabled('correctiveaction')) {
            $ids = DB::table('vendor_ncr_field_values as field')->join('corrective', 'corrective.id', '=', 'field.corrective_id')
                ->whereNull('field.deleted_at')->where('field.field_name', 'vendor_name')->where('field.value', (string) $vendor->id)
                ->whereIn('corrective.type', $types)->where(function ($query) {
                    $query->whereNull('corrective.status')->orWhereNotIn('corrective.status', ['closed', 'closed after due', 'removed']);
                })->distinct()->limit(20)->pluck('corrective.id');
            if ($ids->isNotEmpty()) {
                $this->recordAlert('ncr:'.$vendor->id, $vendor->id, 'Performance', 'Open major supplier NCR records: '.$ids->implode(', ').'.'.$cycleNote);
            }
        }
    }

    private function escalate(Vendor $vendor, $cycle): void
    {
        $submissions = DB::table('vendor_cycle_submissions')->where('cycle_id', $cycle->id)->pluck('submitted_at', 'role');
        $roles = array_diff_key(VendorCycleController::ROLES, $submissions->all());
        if ($roles && $cycle->due_date && $cycle->due_date < today()->toDateString()) {
            $labels = array_column($roles, 1);
            $this->recordAlert('cycle-overdue:'.$cycle->id, $vendor->id, 'Escalation', 'Evaluation #'.$cycle->id.' is overdue. Outstanding: '.implode(', ', $labels).'.');
        }
        if (!$roles && Carbon::parse($submissions->max())->lte(now()->subDays(config('vendor_automation.approval_days')))) {
            $this->recordAlert('approval-overdue:'.$cycle->id, $vendor->id, 'Escalation', 'Evaluation #'.$cycle->id.' is awaiting an independent approval past the target.');
        }
    }

    private function start(Vendor $vendor, bool $healthy): void
    {
        $key = ['vendor_id' => $vendor->id, 'due_date' => Carbon::parse($vendor->due_date)->toDateString()];
        if (!Schema::hasTable('vendor_automation_notices') || DB::table('vendor_automation_starts')->where($key)->exists()) return;
        if (!$healthy) {
            $this->recordAlert('start:'.$vendor->id, $vendor->id, 'Evaluation held', 'The due evaluation is held until the procurement feed is healthy.');
            return;
        }

        $defaults = config('vendor_automation.defaults');
        $assignments = [];
        foreach ($defaults as $field => $fallback) $assignments[$field] = (int) ($vendor->$field ?: $fallback);
        $ids = array_values(array_unique($assignments));
        if (in_array(0, $ids, true) || User::whereIn('id', $ids)->where('approved', true)->count() !== count($ids)) {
            $this->recordAlert('start:'.$vendor->id, $vendor->id, 'Evaluation held', 'Configure an active account for every evaluation role.');
            return;
        }

        $draft = DB::table('vendor_evaluation_evidence_drafts')->where($key)->whereNull('cycle_id')->first();
        $score = $draft ? json_decode($draft->snapshot, true) : [];
        $rubric = config('vendor_automation.rubric');
        $adequate = $rubric === 'service'
            ? ($score['milestones']['due'] ?? 0) >= config('vendor_automation.minimum_schedules')
            : ($score['due'] ?? 0) >= config('vendor_automation.minimum_schedules') && empty($score['unit_conflicts']);
        $fresh = !empty($score['freshness']) && Carbon::parse($score['freshness'])->gte(now()->subHours(config('vendor_automation.feed_max_hours')));
        if (!$adequate || !$fresh || !in_array($rubric, ['product', 'service'], true)) {
            $this->recordAlert('start:'.$vendor->id, $vendor->id, 'Evaluation held', 'The due evaluation needs a fresh, complete evidence draft and a configured rubric.');
            return;
        }

        try {
            DB::transaction(function () use ($vendor, $key, $assignments, $rubric, $draft, $ids) {
                $current = Vendor::where('id', $vendor->id)->lockForUpdate()->first();
                if (!$current || $current->is_deleted || $current->due_date !== $vendor->due_date
                    || DB::table('vendor_automation_starts')->where($key)->exists()
                    || !DB::table('vendor_evaluation_evidence_drafts')->where('id', $draft->id)
                        ->where('snapshot', $draft->snapshot)->whereNull('cycle_id')->exists()) return null;
                $cycles = app(VendorEvaluationCycles::class);
                $cycles->request([$vendor->id], $assignments, null, [
                    'rubric_type' => $rubric, 'due_date' => today()->addDays(config('vendor_automation.cycle_days'))->toDateString(),
                ]);
                $cycleId = $cycles->activeId($vendor->id);
                DB::table('vendor_automation_starts')->insert($key + ['cycle_id' => $cycleId]);
                foreach ($ids as $userId) {
                    DB::table('vendor_automation_notices')->insert(['cycle_id' => $cycleId, 'user_id' => $userId]);
                }
            });
        } catch (HttpExceptionInterface $error) {
            if (!in_array($error->getStatusCode(), [409, 422], true)) throw $error;
            $this->recordAlert('start:'.$vendor->id, $vendor->id, 'Evaluation held', $error->getMessage());
            return;
        }
    }

    private function dispatchCycleNotices(): void
    {
        if (!Schema::hasTable('vendor_automation_notices')) return;
        DB::table('vendor_automation_notices')->whereNull('queued_at')->chunkById(100, function ($notices) {
            foreach ($notices as $notice) {
                $cycle = DB::table('vendor_evaluation_cycles as cycle')->join('vendor', 'vendor.id', '=', 'cycle.vendor_id')
                    ->where('cycle.id', $notice->cycle_id)->where('vendor.is_deleted', false)->whereNull('cycle.superseded_at')
                    ->whereNotExists(function ($query) {
                        $query->selectRaw('1')->from('vendor_cycle_decisions')->whereColumn('cycle_id', 'cycle.id');
                    })->first(['cycle.*']);
                $user = User::where('approved', true)->find($notice->user_id);
                $submitted = $cycle ? DB::table('vendor_cycle_submissions')->where('cycle_id', $cycle->id)->pluck('role')->all() : [];
                $roles = $cycle ? app(\App\Services\VendorEvaluationReminder::class)->pendingRoles($cycle, $submitted)[$notice->user_id] ?? [] : [];
                $outstanding = !empty($roles);
                if ($user && $outstanding && !$this->queueNotice($user, new VendorAutomationNotice(
                    'Evaluation #'.$cycle->id.' for VEN'.$cycle->vendor_id.' is ready.',
                    route('vendor.cycle.show', [$cycle->id, $roles[0]])
                ))) continue;

                if ($user && $outstanding) {
                    DB::table('vendor_automation_notices')->where('id', $notice->id)->update(['queued_at' => now()]);
                } else {
                    DB::table('vendor_automation_notices')->where('id', $notice->id)->delete();
                }
            }
        });
    }

    private function queueNotice(User $user, VendorAutomationNotice $notice): bool
    {
        try {
            Mail::to($user)->queue($notice);
            return true;
        } catch (\Exception $exception) {
            Log::warning('Vendor automation notice could not be queued and will be retried.', [
                'user_id' => $user->id, 'error_type' => get_class($exception),
            ]);
            return false;
        }
    }

    private function recordAlert(string $key, ?int $vendorId, string $kind, string $message): void
    {
        $query = DB::table('vendor_automation_alerts')->where('alert_key', $key);
        $existing = $query->first();
        if (!$existing) {
            DB::table('vendor_automation_alerts')->insertOrIgnore([
                'alert_key' => $key, 'vendor_id' => $vendorId, 'kind' => $kind,
                'message' => $message, 'first_seen' => now(), 'last_seen' => now(),
            ]);
            return;
        }
        $update = ['message' => $message, 'last_seen' => now(), 'resolved_at' => null];
        if ($existing->resolved_at) $update['notified_at'] = null;
        $query->update($update);
    }

    private function notifyOwner(): void
    {
        $owner = User::where('approved', true)->find(config('vendor_automation.owner_id'));
        if (!$owner) return;
        $alerts = DB::table('vendor_automation_alerts')->whereNull('resolved_at')->whereNull('notified_at')
            ->orderBy('first_seen')->limit(50)->get();
        if ($alerts->isEmpty()) return;
        if (!$this->queueNotice($owner, new VendorAutomationNotice(
            $alerts->count().' new Vendor automation alerts need review.', route('vendor.automation.index')
        ))) return;
        DB::table('vendor_automation_alerts')->whereIn('alert_key', $alerts->pluck('alert_key'))->update(['notified_at' => now()]);
    }
}
