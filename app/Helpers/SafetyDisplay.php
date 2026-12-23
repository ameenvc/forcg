<?php

namespace App\Helpers;

use DateTimeImmutable;

class SafetyDisplay
{
    public static function date($value): string
    {
        $value = trim((string) $value);
        foreach (['Y-m-d', 'Y-m-d H:i:s', 'd-m-Y', 'd/m/Y', 'd-m-Y h:i:s A'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && strcasecmp($date->format($format), $value) === 0) {
                return $date->format('d M Y');
            }
        }
        return '—';
    }

    public static function auditTimestamp($value): string
    {
        $value = trim((string) $value);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'd-m-Y h:i:s A', 'd-m-Y H:i:s', 'Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && strcasecmp($date->format($format), $value) === 0) {
                return $date->format(strpos($format, 'i') !== false ? 'd-M-Y H:i' : 'd-M-Y');
            }
        }

        return '—';
    }

    public static function stage($value): string
    {
        $value = trim((string) $value);
        $labels = ['action reviewed, not ok' => 'Action Rejected', 'action reviewed – not okay' => 'Action Rejected',
            'action rejected' => 'Action Rejected', 'action reviewed, ok' => 'Action Approved',
            'action approved' => 'Action Approved'];
        return $labels[strtolower($value)] ?? (getProcessStageValue($value) ?: $value);
    }
}
