<?php

namespace App\Shared\Support;

final class Money
{
    public const SCALE = 4;

    public static function add(string $left, string $right): string
    {
        return bcadd($left, $right, self::SCALE);
    }

    public static function subtract(string $left, string $right): string
    {
        return bcsub($left, $right, self::SCALE);
    }

    public static function isPositive(string $amount): bool
    {
        return bccomp($amount, '0', self::SCALE) === 1;
    }

    public static function isGreaterThanOrEqual(string $left, string $right): bool
    {
        return bccomp($left, $right, self::SCALE) >= 0;
    }

    public static function format(string $amount): string
    {
        return number_format((float) $amount, self::SCALE, '.', '');
    }

    public static function multiply(string $amount, int|float|string $multiplier): string
    {
        return bcmul($amount, (string) $multiplier, self::SCALE);
    }
}
