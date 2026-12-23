<?php

namespace App\Services;

/** Fixed authorization catalogue; available even when a deployment has stale config cache. */
class EnergyPermissions
{
    public static function all() : array
    {
        return ['energy-all-pages' => 'Open Energy Management (assigned records)', 'energy-organization' => 'View and manage organization-wide energy records', 'energy-edit' => 'Create EnPIs, baselines and monitoring readings', 'energy-review' => 'Review assigned baselines and verify assigned readings', 'energy-approve' => 'Approve assigned reviewed baselines', 'energy-analysis' => 'View analysis and export accessible results', 'energy-integrations' => 'Manage scoped gateway credentials and view integration guide', 'energy-archive' => 'Archive accessible EnPIs (retains history)'];
    }
}
