<?php

namespace App\Helpers;

use Carbon\Carbon;
use DateTimeInterface;

class DocumentDate
{
    public static function display($value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('d-M-Y');
        }
        $date = trim((string) $value);
        if ($date === '' || strtoupper($date) === 'NULL') {
            return '—';
        }
        foreach (['Y-m-d', 'Y-m-d H:i:s', 'd-m-Y', 'd-m-Y H:i:s', 'd-m-Y h:i:s A', 'd-M-Y', 'd/m/Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $date);
                if ($parsed && $parsed->format($format) === $date) {
                    return $parsed->format('d-M-Y');
                }
            } catch (\InvalidArgumentException $exception) {
                // Try the next legacy date format.
            }
        }

        return $date;
    }
}
