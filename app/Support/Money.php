<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    public const MAX_MINOR_UNITS = 99_999_999_999_999;

    public static function minorUnits(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new InvalidArgumentException('Money amounts must be non-negative with at most two decimal places.');
        }

        [$units, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $units * 100) + (int) str_pad($fraction, 2, '0');
    }

    public static function fromMinorUnits(int $amount): string
    {
        if ($amount < 0 || $amount > self::MAX_MINOR_UNITS) {
            throw new InvalidArgumentException('Money amount is outside the supported range.');
        }

        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }

    public static function multiply(string $amount, int $quantity): ?string
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Money quantities must not be negative.');
        }

        $unitAmount = self::minorUnits($amount);

        if ($quantity > 0 && $unitAmount > intdiv(self::MAX_MINOR_UNITS, $quantity)) {
            return null;
        }

        return self::fromMinorUnits($unitAmount * $quantity);
    }

    /**
     * @param  iterable<string>  $amounts
     */
    public static function sum(iterable $amounts): ?string
    {
        $total = 0;

        foreach ($amounts as $amount) {
            $minorUnits = self::minorUnits($amount);

            if ($minorUnits > self::MAX_MINOR_UNITS - $total) {
                return null;
            }

            $total += $minorUnits;
        }

        return self::fromMinorUnits($total);
    }
}
