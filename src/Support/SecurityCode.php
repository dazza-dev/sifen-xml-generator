<?php

namespace DazzaDev\SifenXmlGenerator\Support;

/**
 * Generates the random 9 digit security code (dCodSeg) of a DE.
 */
class SecurityCode
{
    /**
     * Generate a security code different from the document number.
     */
    public static function generate(string $documentNumber): string
    {
        do {
            $code = random_int(1, 999999999);
        } while ($code === (int) $documentNumber);

        return str_pad((string) $code, 9, '0', STR_PAD_LEFT);
    }
}
