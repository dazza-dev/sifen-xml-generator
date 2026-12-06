<?php

namespace DazzaDev\SifenXmlGenerator\Support;

/**
 * Computes the SET module 11 check digit used by the RUC and the CDC.
 */
class CheckDigit
{
    /**
     * Calculate the check digit of a number; letters count as their ASCII code.
     */
    public static function calculate(string $number, int $baseMax = 11): int
    {
        $digits = '';
        foreach (str_split(strtoupper($number)) as $char) {
            $digits .= ctype_digit($char) ? $char : (string) ord($char);
        }

        $total = 0;
        $factor = 2;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            if ($factor > $baseMax) {
                $factor = 2;
            }
            $total += (int) $digits[$i] * $factor;
            $factor++;
        }

        $remainder = $total % 11;

        return $remainder > 1 ? 11 - $remainder : 0;
    }
}
