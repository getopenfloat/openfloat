<?php

namespace App\Support;

class Format
{
    private const UNITS = ['', 'k', 'M', 'B', 'T'];

    /**
     * e.g. 1234.5 -> "1234.50".
     */
    public static function credit(int|float|string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    /**
     * Format a percentage with at most one decimal place, e.g. 12.0 -> "12%".
     */
    public static function percentage(int|float|string $value): string
    {
        return self::decimal((float) $value, 1).'%';
    }

    /**
     * Shorten a number with a magnitude unit, e.g. 4700 -> "4.7k", 1250000 -> "1.3M".
     */
    public static function compact(int|float|string $value): string
    {
        $number = (float) $value;
        $unit = 0;

        // Divide by 1000 until the rounded value fits below the next unit (so 999,950 becomes "1M", not "1000k").
        while (abs(round($number, 1)) >= 1000 && $unit < count(self::UNITS) - 1) {
            $number /= 1000;
            $unit++;
        }

        return self::decimal($number, 1).self::UNITS[$unit];
    }

    /**
     * A LIKE pattern that finds the text anywhere, with % and _ taken literally, e.g. "50%" -> "%50\%%".
     */
    public static function likePattern(string $text): string
    {
        return '%'.addcslashes($text, '\\%_').'%';
    }

    private static function decimal(float $number, int $precision): string
    {
        $digits = number_format($number, $precision, '.', '');

        return $precision > 0 ? rtrim(rtrim($digits, '0'), '.') : $digits;
    }
}
