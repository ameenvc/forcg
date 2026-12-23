<?php

namespace App\Services;

use Illuminate\Support\Str;

class IncidentTitles
{
    public const MAX_LENGTH = 120;

    public static function fromReport($report): string
    {
        $description = self::clean($report->incidentdesc ?? '');
        if ($description !== '') {
            $sentences = preg_split('/(?<=[.!?])\s+|\R+/u', $description, 2);
            $headline = self::clean($sentences[0] ?? $description);
            return Str::limit(rtrim($headline, '. ') ?: 'Incident', self::MAX_LENGTH - 3);
        }

        $type = self::clean($report->incident_type ?? '') ?: 'Incident';
        $location = self::clean($report->incidentplace ?? '') ?: self::clean($report->area ?? '');
        $reference = trim((string) ($report->report_no ?? ''));
        return Str::limit($type . ($location !== '' ? ' at ' . $location : ($reference !== '' ? ' ' . $reference : '')), self::MAX_LENGTH - 3);
    }

    public static function forActionRegister($report): string
    {
        $title = trim((string) ($report->title ?? '')) ?: self::fromReport($report);
        if (!preg_match('/^who\s*:\s*(?:mr|mrs|ms|dr)\.?$/iu', $title)) {
            return $title;
        }

        $type = self::clean($report->incident_type ?? '') ?: 'Incident';
        $location = self::clean($report->incidentplace ?? '') ?: self::clean($report->area ?? '');
        $reference = trim((string) ($report->report_no ?? ''));
        return Str::limit($type . ($location !== '' ? ' at ' . $location : ($reference !== '' ? ' ' . $reference : '')), self::MAX_LENGTH);
    }

    private static function clean($value): string
    {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/[\p{Z}\t]+/u', ' ', $text) ?? '');
    }
}
