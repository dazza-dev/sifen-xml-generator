<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

use DazzaDev\SifenXmlGenerator\Models\CatalogItem;
use DazzaDev\SifenXmlGenerator\Support\Date;
use InvalidArgumentException;

/**
 * Conformity of the receiver with a DTE (rGeVeConf).
 */
class Conformity extends Event
{
    /**
     * Partial conformity: goods or services are received later
     */
    public const PARTIAL = 2;

    public string $cdc;

    public CatalogItem $type;

    public ?string $receiptDate = null;

    /**
     * Conformity constructor
     */
    public function __construct(array $data)
    {
        parent::__construct($data);

        $this->cdc = $this->requireCdc($data);
        $this->type = new CatalogItem('tipos-conformidad', $this->require($data, 'type'));

        if ((int) $this->type->getCode() === self::PARTIAL) {
            $this->receiptDate = Date::format($data['receipt_date'] ?? throw new InvalidArgumentException("Falta 'receipt_date' (fecha estimada de recepción) en una conformidad parcial."));
        }
    }

    /**
     * Template name of the event group
     */
    public function getGroup(): string
    {
        return 'conformity';
    }

    /**
     * Data of the event group
     */
    protected function getData(): array
    {
        return [
            'cdc' => $this->cdc,
            'type' => $this->type->getCode(),
            'receipt_date' => $this->receiptDate,
        ];
    }
}
