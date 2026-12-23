<?php

namespace App\Console\Commands;

use App\Services\VendorProcurementEvidence;
use App\Services\VendorWorkflow;
use App\Vendor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class SyncVendorProcurement extends Command
{
    protected $signature = 'vendor:procurement {--drafts : Prepare due evaluation evidence}';
    protected $description = 'Sync read-only supplier procurement evidence or prepare due evaluation drafts';

    public function handle(VendorProcurementEvidence $evidence)
    {
        if (!Schema::hasTable('vendor_procurement_evidence') || !isModuleEnabled('vendormanagement')) return 0;
        if ($this->option('drafts')) return $this->drafts($evidence);

        $endpoint = config('vendor_procurement.endpoint');
        if (!$endpoint) return 0;
        $url = parse_url($endpoint);
        if (!$url || ($url['scheme'] ?? '') !== 'https' || empty($url['host']) || isset($url['user']) || isset($url['pass'])) {
            $this->recordRun('failed', 0, 'Invalid HTTPS connection configuration');
            $this->error('Configure an HTTPS procurement endpoint without embedded credentials.');
            return 1;
        }

        try {
            $http = Http::acceptJson()->timeout(30)->withOptions(['allow_redirects' => false]);
            if ($token = config('vendor_procurement.token')) $http = $http->withToken($token);
            $response = $http->get($endpoint);
            $rows = $response->json('records');
            if (!$response->successful() || !is_array($rows) || count($rows) > 5000
                || count(array_filter($rows, 'is_array')) !== count($rows)) {
                throw new \RuntimeException('Invalid procurement feed.');
            }
            $review = $evidence->review(array_values($rows));
            if ($review['errors']) {
                $this->recordRun('failed', count($rows), count($review['errors']).' invalid or unmatched rows');
                $this->error('Procurement feed rejected. Resolve invalid or unmatched rows.');
                return 1;
            }
            $count = $evidence->save($review);
            $this->recordRun('success', $count);
            $this->info($count.' evidence records synced.');
            return 0;
        } catch (\Exception $exception) {
            $this->recordRun('failed', 0, 'Source request or import failed');
            $this->error('Procurement sync failed. Check the endpoint and validate the source data against the CSV template.');
            return 1;
        }
    }

    private function recordRun(string $state, int $count, ?string $detail = null): void
    {
        if (Schema::hasTable('vendor_feed_runs')) {
            DB::table('vendor_feed_runs')->insert([
                'state' => $state, 'row_count' => $count, 'detail' => $detail, 'created_at' => now(),
            ]);
        }
    }

    private function drafts(VendorProcurementEvidence $evidence): int
    {
        if (!config('vendor_procurement.drafts_enabled')) return 0;
        $workflow = app(VendorWorkflow::class);
        Vendor::where('is_deleted', false)->whereDate('due_date', '<=', today())->whereExists(function ($query) {
            $query->selectRaw('1')->from('vendor_procurement_evidence')->whereColumn('vendor_id', 'vendor.id');
        })->chunkById(100, function ($vendors) use ($workflow, $evidence) {
            foreach ($vendors as $vendor) {
                if ($workflow->approvalStatus($vendor) !== 'approved') continue;
                $evidence->refreshDueDraft($vendor->id);
            }
        });
        return 0;
    }
}
