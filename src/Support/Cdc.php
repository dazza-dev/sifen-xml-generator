<?php

namespace DazzaDev\SifenXmlGenerator\Support;

use InvalidArgumentException;

/**
 * Builds the 44 character control code (CDC) that identifies a DE.
 */
class Cdc
{
    /**
     * Build the CDC from its parts.
     *
     * @param  string  $date  Emission date in Ymd format
     */
    public static function build(
        int $documentType,
        string $ruc,
        int $rucCheckDigit,
        string $establishment,
        string $emissionPoint,
        string $number,
        int $taxpayerType,
        string $date,
        int $emissionType,
        string $securityCode
    ): string {
        $base = str_pad((string) $documentType, 2, '0', STR_PAD_LEFT)
            .str_pad($ruc, 8, '0', STR_PAD_LEFT)
            .$rucCheckDigit
            .str_pad($establishment, 3, '0', STR_PAD_LEFT)
            .str_pad($emissionPoint, 3, '0', STR_PAD_LEFT)
            .str_pad($number, 7, '0', STR_PAD_LEFT)
            .$taxpayerType
            .$date
            .$emissionType
            .str_pad($securityCode, 9, '0', STR_PAD_LEFT);

        if (strlen($base) !== 43) {
            throw new InvalidArgumentException("No se pudo armar el CDC: '{$base}' no tiene 43 caracteres.");
        }

        return $base.CheckDigit::calculate($base);
    }

    /**
     * Check that a CDC has 44 characters and a valid check digit.
     */
    public static function isValid(string $cdc): bool
    {
        if (! preg_match('/^[0-9]{2}[0-9]{7}[0-9A-D][0-9]{34}$/', $cdc)) {
            return false;
        }

        return CheckDigit::calculate(substr($cdc, 0, 43)) === (int) substr($cdc, 43, 1);
    }
}
