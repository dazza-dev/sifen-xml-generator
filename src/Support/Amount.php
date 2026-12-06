<?php

namespace DazzaDev\SifenXmlGenerator\Support;

/**
 * Decimal arithmetic helpers on numeric strings, backed by bcmath.
 */
class Amount
{
    /**
     * Scale used for intermediate operations.
     */
    public const SCALE = 16;

    /**
     * Normalize an int, float or numeric string into a plain decimal string.
     */
    public static function from(int|float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        if (is_float($value)) {
            $value = rtrim(rtrim(sprintf('%.8F', $value), '0'), '.');
        }

        $value = trim((string) $value);

        if (! is_numeric($value)) {
            throw new \InvalidArgumentException("El valor '{$value}' no es numérico.");
        }

        return bcadd($value, '0', self::SCALE);
    }

    /**
     * Round half up to the given number of decimals.
     */
    public static function round(string $value, int $decimals): string
    {
        $offset = '0.'.str_repeat('0', $decimals).'5';

        return str_starts_with($value, '-')
            ? bcsub($value, $offset, $decimals)
            : bcadd($value, $offset, $decimals);
    }

    /**
     * Round and drop trailing zeros, as SIFEN expects decimal fields.
     */
    public static function format(string $value, int $decimals = 8): string
    {
        $rounded = self::round($value, $decimals);

        if (str_contains($rounded, '.')) {
            $rounded = rtrim(rtrim($rounded, '0'), '.');
        }

        return $rounded === '-0' ? '0' : $rounded;
    }

    /**
     * Add a list of amounts.
     *
     * @param  string[]  $values
     */
    public static function sum(array $values): string
    {
        return array_reduce($values, fn (string $carry, string $value) => bcadd($carry, $value, self::SCALE), '0');
    }

    /**
     * Multiply two amounts.
     */
    public static function mul(string $a, string $b): string
    {
        return bcmul($a, $b, self::SCALE);
    }

    /**
     * Divide two amounts.
     */
    public static function div(string $a, string $b): string
    {
        return bcdiv($a, $b, self::SCALE);
    }

    /**
     * Subtract two amounts.
     */
    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, self::SCALE);
    }

    /**
     * Check whether an amount is greater than zero.
     */
    public static function isPositive(string $value): bool
    {
        return bccomp($value, '0', self::SCALE) === 1;
    }

    /**
     * Check whether an amount is lower than zero.
     */
    public static function isNegative(string $value): bool
    {
        return bccomp($value, '0', self::SCALE) === -1;
    }
}
