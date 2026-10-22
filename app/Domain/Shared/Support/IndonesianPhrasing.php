<?php

declare(strict_types=1);

namespace App\Domain\Shared\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class IndonesianPhrasing
{
    /**
     * Format a count and noun naturally in Indonesian without English pluralization like (s).
     * e.g. countNoun(1, 'hari') -> '1 hari'
     *      countNoun(5, 'kartu') -> '5 kartu'
     */
    public static function countNoun(int $count, string $noun): string
    {
        return "{$count} {$noun}";
    }

    /**
     * Format a date into standard natural Indonesian date phrase.
     * e.g. 'Senin, 22 Oktober 2026' or '22 Oktober 2026'
     */
    public static function date(CarbonInterface|string $date, bool $withDay = true): string
    {
        $carbon = is_string($date) ? Carbon::parse($date) : Carbon::instance($date);
        $format = $withDay ? 'l, d F Y' : 'd F Y';

        return $carbon->locale('id')->translatedFormat($format);
    }

    /**
     * Format time with Indonesian conventions (e.g. 07.15 WIB or 07:15 WIB).
     */
    public static function time(CarbonInterface|string $date, ?string $timezoneSuffix = null): string
    {
        $carbon = is_string($date) ? Carbon::parse($date) : Carbon::instance($date);
        $timeStr = $carbon->format('H.i');

        return $timezoneSuffix ? "{$timeStr} {$timezoneSuffix}" : $timeStr;
    }

    /**
     * Format relative time in natural Indonesian.
     * e.g. 'baru saja', '5 menit yang lalu', 'kemarin', '2 hari yang lalu'
     */
    public static function relative(CarbonInterface|string $date): string
    {
        $carbon = is_string($date) ? Carbon::parse($date) : Carbon::instance($date);

        return $carbon->locale('id')->diffForHumans();
    }
}
