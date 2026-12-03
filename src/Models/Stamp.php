<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use InvalidArgumentException;

/**
 * Stamp (timbrado) data: number, establishment, emission point and validity start.
 */
class Stamp
{
    public string $number;

    public string $establishment;

    public string $emissionPoint;

    public string $startDate;

    public ?string $serie = null;

    /**
     * Stamp constructor
     */
    public function __construct(array $data)
    {
        $this->number = str_pad((string) $data['number'], 8, '0', STR_PAD_LEFT);
        $this->establishment = str_pad((string) $data['establishment'], 3, '0', STR_PAD_LEFT);
        $this->emissionPoint = str_pad((string) $data['emission_point'], 3, '0', STR_PAD_LEFT);
        $this->startDate = $data['start_date'];

        if (! empty($data['serie'])) {
            $this->serie = strtoupper($data['serie']);
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->startDate)) {
            throw new InvalidArgumentException('La fecha de inicio del timbrado debe tener el formato AAAA-MM-DD.');
        }
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'establishment' => $this->establishment,
            'emission_point' => $this->emissionPoint,
            'start_date' => $this->startDate,
            'serie' => $this->serie,
        ];
    }
}
