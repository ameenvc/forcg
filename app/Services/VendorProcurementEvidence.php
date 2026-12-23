<?php

namespace App\Services;

use App\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VendorProcurementEvidence
{
    public const COLUMNS = ['legal_entity', 'vendor_account', 'kind', 'source_id', 'parent_id', 'event_date', 'quantity', 'rejected', 'unit', 'status'];
    public const VERSION = 'procurement-v1';

    public function csv(string $path): array
    {
        $file = new \SplFileObject($path);
        $header = $file->fgetcsv();
        if (!is_array($header)) {
            throw ValidationException::withMessages(['evidence' => 'The evidence file is empty.']);
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($header[0] ?? ''));
        if ($header !== self::COLUMNS) {
            throw ValidationException::withMessages(['evidence' => 'Use the procurement evidence template with its original headings.']);
        }
        $rows = [];
        while (!$file->eof()) {
            $row = $file->fgetcsv();
            if ($row === false || $row === [null]) continue;
            if (count($row) !== count($header) || count($rows) >= 5000) {
                throw ValidationException::withMessages(['evidence' => 'Use at most 5,000 rows with all template columns.']);
            }
            $rows[] = array_combine($header, $row);
        }
        return $rows;
    }

    public function review(array $rows): array
    {
        $vendors = Vendor::whereNotNull('vendor_account_number')->get(['id', 'vendor_account_number', 'vendor_legal_entity', 'is_deleted'])
            ->groupBy(function ($vendor) {
                return json_encode([strtoupper(trim((string) $vendor->vendor_legal_entity)), strtoupper(trim((string) $vendor->vendor_account_number))]);
            });
        $accepted = $errors = [];
        foreach ($rows as $index => $row) {
            $row = array_map(function ($value) { return is_string($value) && trim($value) === '' ? null : (is_string($value) ? trim($value) : $value); }, $row);
            $validator = Validator::make($row, [
                'legal_entity' => 'required|string|max:80',
                'vendor_account' => 'required|string|max:80',
                'kind' => 'required|in:schedule,receipt,inspection,milestone',
                'source_id' => 'required|string|max:100',
                'parent_id' => 'nullable|required_if:kind,receipt|string|max:100',
                'event_date' => 'required|date_format:Y-m-d',
                'quantity' => 'nullable|required_if:kind,schedule,receipt,inspection|numeric|between:-1000000000,1000000000',
                'rejected' => 'nullable|required_if:kind,inspection|numeric|min:0',
                'unit' => 'nullable|required_if:kind,schedule,receipt,inspection|string|max:20',
                'status' => 'nullable|in:open,closed,cancelled,accepted',
            ]);
            $label = $index + 2;
            if ($validator->fails()) {
                $errors[$label] = $validator->errors()->first();
                continue;
            }
            $row = $validator->validated();
            $identity = json_encode([strtoupper($row['legal_entity']), strtoupper($row['vendor_account'])]);
            $matches = $vendors->get($identity, collect());
            if ($matches->count() !== 1 || $matches->first()->is_deleted) {
                $errors[$label] = 'The vendor account and legal entity do not match one active vendor.';
                continue;
            }
            $quantity = (float) ($row['quantity'] ?? 0);
            if (in_array($row['kind'], ['schedule', 'inspection'], true) && $quantity <= 0
                || $row['kind'] === 'inspection' && (float) $row['rejected'] > $quantity) {
                $errors[$label] = 'Check the ordered, inspected and rejected quantities.';
                continue;
            }
            $vendor = $matches->first();
            $key = hash('sha256', json_encode([$identity, $row['kind'], $row['source_id']]));
            if (isset($accepted[$key])) {
                $errors[$label] = 'Duplicate source record in this batch.';
                continue;
            }
            $accepted[$key] = [
                'record_key' => $key, 'vendor_id' => $vendor->id, 'kind' => $row['kind'],
                'source_id' => $row['source_id'], 'parent_id' => $row['parent_id'] ?? null,
                'event_date' => $row['event_date'], 'payload' => json_encode($row, JSON_THROW_ON_ERROR),
                'imported_at' => now(),
            ];
        }
        $parents = [];
        foreach ($accepted as $row) {
            if (!$row['parent_id'] && in_array($row['kind'], ['schedule', 'milestone'], true)) {
                $parents[$row['vendor_id']][$row['kind']][$row['source_id']] = true;
            }
        }
        foreach ($accepted as $row) {
            if (!$row['parent_id'] || !in_array($row['kind'], ['receipt', 'milestone'], true)) continue;
            $parentKind = $row['kind'] === 'receipt' ? 'schedule' : 'milestone';
            if (!isset($parents[$row['vendor_id']][$parentKind][$row['parent_id']])
                && !DB::table('vendor_procurement_evidence')->where([
                    'vendor_id' => $row['vendor_id'], 'kind' => $parentKind, 'source_id' => $row['parent_id'], 'parent_id' => null,
                ])->exists()) {
                $errors['source '.$row['source_id']] = 'The parent schedule or milestone was not found for this vendor.';
            }
        }
        return ['rows' => $accepted, 'errors' => $errors];
    }

    public function save(array $review): int
    {
        if ($review['errors']) {
            throw ValidationException::withMessages(['evidence' => 'Fix the import errors before saving evidence.']);
        }
        $refresh = config('vendor_procurement.drafts_enabled')
            && \Illuminate\Support\Facades\Schema::hasTable('vendor_evaluation_evidence_drafts');
        $vendorIds = array_unique(array_column($review['rows'], 'vendor_id'));
        DB::transaction(function () use ($review, $refresh, $vendorIds) {
            if ($refresh) {
                // Use the same lock order as evaluation requests before writing evidence.
                Vendor::whereIn('id', $vendorIds)->orderBy('id')->lockForUpdate()->get(['id']);
            }
            foreach ($review['rows'] as $key => $row) {
                DB::table('vendor_procurement_evidence')->updateOrInsert(['record_key' => $key], $row);
            }
            if ($refresh) {
                foreach ($vendorIds as $vendorId) $this->refreshDueDraft($vendorId);
            }
        });
        return count($review['rows']);
    }

    public function refreshDueDraft(int $vendorId): void
    {
        DB::transaction(function () use ($vendorId) {
            $vendor = Vendor::where('id', $vendorId)->where('is_deleted', false)->lockForUpdate()->first();
            if (!$vendor || !$vendor->due_date || $vendor->due_date > today()->toDateString()
                || app(VendorWorkflow::class)->approvalStatus($vendor) !== 'approved') {
                return;
            }
            $due = \Carbon\Carbon::parse($vendor->due_date);
            $key = ['vendor_id' => $vendorId, 'due_date' => $due->toDateString()];
            $drafts = DB::table('vendor_evaluation_evidence_drafts');
            $draft = (clone $drafts)->where($key)->first();
            if ($draft && $draft->cycle_id) return;

            $snapshot = json_encode($this->scorecard($vendorId, $due->copy()->subMonthsNoOverflow(6)->toDateString(), $due->toDateString()), JSON_THROW_ON_ERROR);
            if ($draft) {
                (clone $drafts)->where('id', $draft->id)->whereNull('cycle_id')->update(['snapshot' => $snapshot]);
            } else {
                $drafts->insert($key + ['snapshot' => $snapshot, 'created_at' => now()]);
            }
        });
    }

    public function scorecard(int $vendorId, string $from, string $to): array
    {
        $base = DB::table('vendor_procurement_evidence')->where('vendor_id', $vendorId);
        $records = (clone $base)->whereBetween('event_date', [$from, $to])->whereIn('kind', ['schedule', 'inspection'])->get();
        $schedules = $records->where('kind', 'schedule');
        $receipts = (clone $base)->where('kind', 'receipt')->whereIn('parent_id', $schedules->pluck('source_id'))
            ->where('event_date', '<=', $to)->get()->groupBy('parent_id');
        $onTime = $due = $unitConflicts = 0;
        $references = $quality = [];
        foreach ($schedules as $schedule) {
            $data = json_decode($schedule->payload, true);
            if (($data['status'] ?? '') === 'cancelled') continue;
            $matching = $receipts->get($schedule->source_id, collect());
            $net = 0;
            foreach ($matching as $receipt) {
                $event = json_decode($receipt->payload, true);
                if (($event['status'] ?? '') === 'cancelled') continue;
                if (strcasecmp($data['unit'], $event['unit']) !== 0) {
                    $unitConflicts++;
                    continue 2;
                }
                if ($receipt->event_date <= $schedule->event_date) $net += (float) $event['quantity'];
            }
            $due++;
            if ($net >= (float) $data['quantity']) $onTime++;
            $references[] = $schedule->source_id;
        }
        foreach ($records->where('kind', 'inspection') as $inspection) {
            $data = json_decode($inspection->payload, true);
            if (($data['status'] ?? '') === 'cancelled') continue;
            $unit = strtoupper($data['unit']);
            $quality[$unit] = $quality[$unit] ?? ['inspected' => 0, 'rejected' => 0];
            $quality[$unit]['inspected'] += (float) $data['quantity'];
            $quality[$unit]['rejected'] += (float) $data['rejected'];
        }
        $milestones = ['due' => 0, 'on_time' => 0];
        $events = (clone $base)->where('kind', 'milestone')->where('event_date', '<=', $to)->get();
        $acceptances = $events->filter(function ($event) { return $event->parent_id !== null; })->groupBy('parent_id');
        foreach ($events->whereNull('parent_id')->where('event_date', '>=', $from) as $event) {
            $data = json_decode($event->payload, true);
            if (($data['status'] ?? '') === 'cancelled') continue;
            $milestones['due']++;
            if ($acceptances->get($event->source_id, collect())->contains(function ($acceptance) use ($event) {
                return $acceptance->event_date <= $event->event_date
                    && (json_decode($acceptance->payload, true)['status'] ?? '') === 'accepted';
            })) $milestones['on_time']++;
        }
        return [
            'version' => self::VERSION, 'from' => $from, 'to' => $to, 'on_time' => $onTime, 'due' => $due,
            'quality' => $quality, 'milestones' => $milestones, 'unit_conflicts' => $unitConflicts, 'schedule_ids' => $references,
            'inspection_ids' => $records->where('kind', 'inspection')->pluck('source_id')->values()->all(),
            'freshness' => (clone $base)->max('imported_at'),
        ];
    }
}
