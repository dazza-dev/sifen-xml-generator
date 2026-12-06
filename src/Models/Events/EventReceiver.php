<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

use DazzaDev\SifenXmlGenerator\Models\CatalogItem;
use DazzaDev\SifenXmlGenerator\Models\Ruc;
use InvalidArgumentException;

/**
 * Receiver that registers a receipt notification or an unawareness event.
 */
class EventReceiver
{
    /**
     * Receiver is a taxpayer with RUC
     */
    public const TAXPAYER = 1;

    public int $type;

    public string $name;

    public ?Ruc $ruc = null;

    public ?CatalogItem $documentType = null;

    public ?string $documentNumber = null;

    /**
     * EventReceiver constructor
     */
    public function __construct(array $data)
    {
        $this->type = (int) ($data['type'] ?? throw new InvalidArgumentException("Falta 'receiver.type' (1 contribuyente, 2 no contribuyente)."));
        $this->name = $data['name'] ?? throw new InvalidArgumentException("Falta 'receiver.name'.");

        if ($this->type === self::TAXPAYER) {
            $this->ruc = new Ruc($data['ruc'] ?? '');

            return;
        }

        $this->documentType = new CatalogItem('tipos-documento-identidad', $data['document_type'] ?? 0);
        $this->documentNumber = (string) ($data['document_number'] ?? throw new InvalidArgumentException("Falta 'receiver.document_number'."));
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'name' => $this->name,
            'ruc' => $this->ruc?->toArray(),
            'document_type' => $this->documentType?->getCode(),
            'document_number' => $this->documentNumber,
        ];
    }
}
