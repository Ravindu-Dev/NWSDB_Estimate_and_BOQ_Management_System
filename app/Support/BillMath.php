<?php

namespace App\Support;

use UnexpectedValueException;

class BillMath
{
    public const MAX_AMOUNT = '9999999999999999.99';

    /** @return numeric-string|null */
    public static function decimal(mixed $value, int $precision, int $scale): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }
        $value = trim((string) $value);
        if (strlen($value) > 64 || ! preg_match('/\A(?:[0-9]+(?:\.[0-9]{1,'.$scale.'})?|\.[0-9]{1,'.$scale.'})\z/', $value)) {
            return null;
        }
        if (str_starts_with($value, '.')) {
            $value = '0'.$value;
        }
        $maximum = str_repeat('9', $precision - $scale).'.'.str_repeat('9', $scale);
        if (! is_numeric($value) || ! is_numeric($maximum) || bccomp($value, $maximum, $scale) > 0) {
            return null;
        }

        return bcadd($value, '0', $scale);
    }

    /** @param numeric-string $quantity
     * @param  numeric-string  $rate
     * @return numeric-string|null
     */
    public static function measured(string $quantity, string $rate): ?string
    {
        $amount = bcadd(bcmul($quantity, $rate, 8), '0.005', 2);

        return bccomp($amount, self::MAX_AMOUNT, 2) > 0 ? null : $amount;
    }

    /** @param iterable<string|null> $amounts
     * @return numeric-string
     */
    public static function sum(iterable $amounts): string
    {
        $total = '0.00';
        foreach ($amounts as $amount) {
            if ($amount !== null) {
                if (! is_numeric($amount) || ! preg_match('/\A[0-9]+\.[0-9]{2}\z/', $amount)) {
                    throw new UnexpectedValueException('Stored amounts must be nonnegative decimal values with two decimal places.');
                }
                $total = bcadd($total, $amount, 2);
            }
        }

        return $total;
    }
}
