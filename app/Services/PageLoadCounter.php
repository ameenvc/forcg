<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Preserve analytics with a single atomic, scoped write on existing installations. */
class PageLoadCounter
{
    const COLUMNS = ['energyperformance','correctiveaction','riskmanagement','objectives','opportunity','compliance',
        'enviaspects','auditmanagement','ohsrisk','documentmanagement','complaintmanagement',
        'contextmanagement','vendormanagement','incidentreport','hse','hr','maintainance',
        'calibration','occhealth','wastemanagement','nearmiss','managementreview','elearning',
        'customer_satisfaction','emergencyresponse'];

    public function record(string $column, bool $timestamps = false): void
    {
        if (!in_array($column, self::COLUMNS, true)) throw new \InvalidArgumentException('Unknown module counter.');
        $increment = function () use ($column, $timestamps) {
            $values = [$column => DB::raw('COALESCE(' . $column . ', 0) + 1')];
            if ($timestamps) $values['updated_at'] = now();
            return DB::table('modpageload')->where('id', 1)->update($values);
        };
        if ($increment()) return;
        $seed = ['id' => 1];
        if ($timestamps) $seed += ['created_at' => now(), 'updated_at' => now()];
        DB::table('modpageload')->insertOrIgnore($seed);
        $increment();
    }
}
