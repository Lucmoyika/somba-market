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

    public static function percentage(string $amount, string $rate): string
    {
        $amountMinor = self::minorUnits($amount);
        $rateBasisPoints = self::minorUnits($rate);

        if ($rateBasisPoints > 10_000) {
            throw new InvalidArgumentException('Money percentages must be between zero and one hundred.');
        }

        return self::fromMinorUnits(intdiv(($amountMinor * $rateBasisPoints) + 5_000, 10_000));
    }

    public static function subtract(string $amount, string $deduction): string
    {
        $amountMinor = self::minorUnits($amount);
        $deductionMinor = self::minorUnits($deduction);

        if ($deductionMinor > $amountMinor) {
            throw new InvalidArgumentException('Money subtraction cannot produce a negative amount.');
        }

        return self::fromMinorUnits($amountMinor - $deductionMinor);
    }

    /**
     * @param  iterable<string>  $credits
     * @param  iterable<string>  $debits
     */
    public static function net(iterable $credits, iterable $debits): string
    {
        $minorUnits = 0;

        foreach ($credits as $amount) {
            $minorUnits += self::minorUnits($amount);
        }

        foreach ($debits as $amount) {
            $minorUnits -= self::minorUnits($amount);
        }

        $formatted = sprintf('%d.%02d', intdiv(abs($minorUnits), 100), abs($minorUnits) % 100);

        return $minorUnits < 0 ? '-'.$formatted : $formatted;
    }

    public static function isAtLeast(string $balance, string $amount): bool
    {
        return self::signedMinorUnits($balance) >= self::minorUnits($amount);
    }

    public static function signedMinorUnits(string $amount): int
    {
        if (! preg_match('/^-?\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new InvalidArgumentException('Money amounts must have at most two decimal places.');
        }

        $negative = str_starts_with($amount, '-');

        return ($negative ? -1 : 1) * self::minorUnits(ltrim($amount, '-'));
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
