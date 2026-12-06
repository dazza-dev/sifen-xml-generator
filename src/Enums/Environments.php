<?php

namespace DazzaDev\SifenXmlGenerator\Enums;

enum Environments: int
{
    case TEST = 1;
    case PRODUCTION = 2;

    /**
     * Returns the display name for the environment
     */
    public function name(): string
    {
        return match ($this) {
            self::TEST => 'Pruebas',
            self::PRODUCTION => 'Producción',
        };
    }

    /**
     * Get the environment as an array
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name(),
            'code' => $this->value,
        ];
    }

    /**
     * Check if environment is test
     */
    public function isTest(): bool
    {
        return $this === self::TEST;
    }

    /**
     * Check if environment is production
     */
    public function isProduction(): bool
    {
        return $this === self::PRODUCTION;
    }

    /**
     * Base URL of the SIFEN QR query page
     */
    public function qrUrl(): string
    {
        return match ($this) {
            self::TEST => 'https://ekuatia.set.gov.py/consultas-test/qr?',
            self::PRODUCTION => 'https://ekuatia.set.gov.py/consultas/qr?',
        };
    }
}
