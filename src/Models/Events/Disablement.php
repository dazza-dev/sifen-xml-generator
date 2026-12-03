<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

use DazzaDev\SifenXmlGenerator\Models\CatalogItem;
use InvalidArgumentException;

/**
 * Disablement of a range of unused document numbers (rGeVeInu).
 */
class Disablement extends Event
{
    /**
     * Maximum numbers disabled by one event
     */
    public const MAX_RANGE = 1000;

    public string $stampNumber;

    public string $establishment;

    public string $emissionPoint;

    public string $startNumber;

    public string $endNumber;

    public CatalogItem $documentType;

    public string $reason;

    public ?string $serie = null;

    /**
     * Disablement constructor
     */
    public function __construct(array $data)
    {
        parent::__construct($data);

        $this->stampNumber = (string) $this->require($data, 'stamp_number');
        $this->establishment = str_pad((string) $this->require($data, 'establishment'), 3, '0', STR_PAD_LEFT);
        $this->emissionPoint = str_pad((string) $this->require($data, 'emission_point'), 3, '0', STR_PAD_LEFT);
        $start = (int) $this->require($data, 'start_number');
        $end = (int) $this->require($data, 'end_number');
        $this->documentType = new CatalogItem('tipos-documento', $this->require($data, 'document_type'));
        $this->reason = $this->require($data, 'reason');
        $this->serie = $data['serie'] ?? null;

        if ($start < 1 || $end < $start) {
            throw new InvalidArgumentException("El rango a inutilizar no es válido: 'end_number' debe ser mayor o igual a 'start_number'.");
        }

        if ($end - $start + 1 > self::MAX_RANGE) {
            throw new InvalidArgumentException('Se pueden inutilizar hasta 1000 números por evento.');
        }

        $this->startNumber = str_pad((string) $start, 7, '0', STR_PAD_LEFT);
        $this->endNumber = str_pad((string) $end, 7, '0', STR_PAD_LEFT);
    }

    /**
     * Template name of the event group
     */
    public function getGroup(): string
    {
        return 'disablement';
    }

    /**
     * Data of the event group
     */
    protected function getData(): array
    {
        return [
            'stamp_number' => $this->stampNumber,
            'establishment' => $this->establishment,
            'emission_point' => $this->emissionPoint,
            'start_number' => $this->startNumber,
            'end_number' => $this->endNumber,
            'document_type' => $this->documentType->getCode(),
            'reason' => $this->reason,
            'serie' => $this->serie,
        ];
    }
}
