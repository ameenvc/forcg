<?php

namespace App\Helpers\Calibration;

use DateTimeImmutable;
use DateTimeInterface;

class CalibrationDate
{
    public static function parse($value): ?DateTimeInterface
    {
        if ($value instanceof DateTimeInterface) return $value;
        $value = trim((string) $value);
        if ($value === '') return null;

        foreach (['Y-m-d', 'Y-m-d H:i:s', 'd-M-Y', 'j-M-Y', 'd M Y', 'n/j/Y', 'm/d/Y', 'd-m-Y', 'j-n-Y', 'd/m/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && strcasecmp($date->format($format), $value) === 0) return $date;
        }
        return null;
    }

    public static function display($value, string $empty = '—'): string
    {
        $date = self::parse($value);
        return $date ? $date->format('d-M-Y') : $empty;
    }
}
