<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Format tanggal Indonesia yang konsisten di seluruh halaman pembayaran,
 * tanpa bergantung pada APP_LOCALE (yang tetap "en" untuk string framework).
 */
class IndonesianDate
{
    public static function dateTime(?CarbonInterface $value): string
    {
        return self::localize($value)?->translatedFormat('d F Y, H:i').' WIB' ?? '—';
    }

    public static function date(?CarbonInterface $value): string
    {
        return self::localize($value)?->translatedFormat('d F Y') ?? '—';
    }

    public static function dateTimeWithDay(?CarbonInterface $value): string
    {
        return self::localize($value)?->translatedFormat('l, d F Y · H:i').' WIB' ?? '—';
    }

    private static function localize(?CarbonInterface $value): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        return Carbon::instance($value)->locale('id');
    }
}