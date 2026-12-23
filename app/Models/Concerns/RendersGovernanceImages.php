<?php

namespace App\Models\Concerns;

use App\Services\GovernanceImages;

trait RendersGovernanceImages
{
    public function getRichTextAttribute($value)
    {
        return $value === null ? null : app(GovernanceImages::class)->forBrowser($value);
    }
}
