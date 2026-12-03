<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Support\CheckDigit;
use InvalidArgumentException;

/**
 * A RUC with its check digit, accepted as "80012345-6" or "80012345".
 */
class Ruc
{
    public string $number;

    public int $checkDigit;

    /**
     * Ruc constructor
     */
    public function __construct(string $ruc)
    {
        $parts = explode('-', strtoupper(trim($ruc)));
        $this->number = $parts[0];

        if (! preg_match('/^[1-9][0-9]*[0-9A-D]?$/', $this->number) || strlen($this->number) > 8) {
            throw new InvalidArgumentException("RUC inválido: {$ruc}.");
        }

        $this->checkDigit = CheckDigit::calculate($this->number);

        if (isset($parts[1]) && (int) $parts[1] !== $this->checkDigit) {
            throw new InvalidArgumentException("El dígito verificador del RUC {$ruc} no es correcto, debería ser {$this->checkDigit}.");
        }
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'check_digit' => $this->checkDigit,
        ];
    }
}
