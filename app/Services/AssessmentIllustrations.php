<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AssessmentIllustrations
{
    public const ARTWORK_SHEETS = [
        'hazard-illustrations',
        'aspect-illustrations',
        'hazard-examples',
        'additional-hazard-examples',
        'general-and-topic-examples',
        'cable-materials',
    ];

    public function catalog(string $module)
    {
        $table = $module === 'aspect' ? 'standard_environmental_aspects' : 'standard_hazards';
        $examples = collect(config('assessment_illustrations.'.$module, []))
            ->map(function ($entry, $code) {
                return (object) ['code' => $code, 'name' => $entry['name']];
            });
        if (Schema::hasTable($table)) {
            $examples = $examples->merge(DB::table($table)->get(['code', 'name'])->keyBy('code'));
        }

        return $examples->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function choices(string $module)
    {
        $items = $module === 'aspect' ? 'enviaspects' : 'ohsrisk';
        $catalog = $module === 'aspect' ? 'standard_environmental_aspects' : 'standard_hazards';
        if (!Schema::hasColumn($items, 'standard_visual') || !Schema::hasTable($catalog)) {
            return collect();
        }
        $images = config('assessment_illustrations.'.$module, []);

        return DB::table($catalog)->whereIn('code', array_keys($images))->orderBy('name')->get()->map(function ($entry) use ($images) {
            $entry->image = $images[$entry->code]['image'];
            return $entry;
        });
    }

    public function forGallery(string $module, ?string $selected, ?string $subject): ?array
    {
        $images = config('assessment_illustrations.'.$module, []);
        if (isset($images[$selected])) {
            return $images[$selected];
        }

        $patterns = $module === 'aspect' ? [
            'aspect-pvc-cable' => '/(?=.*\bpvc\b)(?=.*\b(?:insulation|cables?)\b)/i',
            'aspect-copper-cable' => '/(?=.*\bcopper\b)(?=.*\bcables?\b)/i',
            'aspect-spill' => '/\b(?:chemical|oil|fuel)\s+(?:spill(?:age)?|leak(?:age)?)\b/i',
            'aspect-noise' => '/\bnoise\b/i',
            'aspect-fuel' => '/\b(?:fuel|diesel)\s+(?:use|consumption)\b/i',
            'aspect-water-use' => '/\b(?:water\s+(?:use|consumption)|(?:use|consumption)\s+of\b[^.!?]*\bwater)\b/i',
            'aspect-dust' => '/\bdust emissions?\b/i',
            'water' => '/\bwastewater discharge\b/i',
        ] : [
            'traffic' => '/\bfork[ -]?lifts?\b/i',
            'height' => '/\b(?:ladders?|working at height|elevated platform)\b/i',
            'spill' => '/\bchemical\s+(?:spill|splash)\b/i',
            'confined-space' => '/\bconfined space\b/i',
        ];
        foreach ($patterns as $code => $pattern) {
            if (preg_match($pattern, $subject ?? '')) {
                return $images[$code] ?? null;
            }
        }

        return null;
    }

    public function forRows(string $module, $rows): array
    {
        $choices = $this->choices($module);
        $columns = [];
        foreach ((array) $rows as $index => $row) {
            $code = $this->value($row['standard_visual'] ?? null, $choices);
            $columns[$index] = $choices->isEmpty() ? [] : ['standard_visual' => $code];
        }

        return $columns;
    }

    public function value($value, $choices): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || !$choices->contains('code', $value)) {
            throw ValidationException::withMessages(['standard_visual' => 'Choose an illustration from the standard library.']);
        }

        return $value;
    }
}
