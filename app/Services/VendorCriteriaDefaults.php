<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VendorCriteriaDefaults
{
    public function restore(): int
    {
        if (!Schema::hasTable('vendordetails')) {
            return 0;
        }

        $defaults = require database_path('seeders/data/vendor-evaluation-criteria.php');
        $groups = collect($defaults)->groupBy(function ($criterion) {
            return $criterion['type'].'|'.$criterion['filled_by'];
        });

        $inserted = 0;
        foreach ($groups as $criteria) {
            $sample = $criteria->first();
            $hasCriteria = DB::table('vendordetails')
                ->whereRaw('LOWER(TRIM(type)) = ?', [strtolower($sample['type'])])
                ->whereRaw('LOWER(TRIM(filled_by)) = ?', [strtolower($sample['filled_by'])])
                ->where('score', '>', 0)->exists();

            if (!$hasCriteria) {
                DB::table('vendordetails')->insert($criteria->values()->all());
                $inserted += $criteria->count();
            }
        }

        return $inserted;
    }

}
