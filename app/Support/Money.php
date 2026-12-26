<?php

namespace App\Support;

class Money
{
    public static function minorUnits(string $decimal): int
    {
        [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function decimal(int $minorUnits): string
    {
        return sprintf('%d.%02d', intdiv($minorUnits, 100), $minorUnits % 100);
    }

    public static function mmk(string $decimal): string
    {
        $minorUnits = self::minorUnits($decimal);
        $whole = number_format(intdiv($minorUnits, 100));

        return $whole.($minorUnits % 100 ? sprintf('.%02d', $minorUnits % 100) : '').' MMK';
    }
}
