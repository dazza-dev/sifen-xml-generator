<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use InvalidArgumentException;

/**
 * Credit or debit note (NCE/NDE): issue reason plus at least one associated document.
 */
abstract class Note extends Document
{
    public CatalogItem $reason;

    /**
     * Note constructor
     */
    public function __construct(Environments $environment, int $documentType, array $data)
    {
        if (empty($data['associated_documents'])) {
            throw new InvalidArgumentException('La nota debe tener al menos un documento asociado.');
        }

        unset($data['transaction_type']);

        parent::__construct($environment, $documentType, $data);

        $this->reason = new CatalogItem('motivos-emision', $data['reason'] ?? throw new InvalidArgumentException("Falta 'reason' (motivo de emisión) en la nota."));

        if ($this->receiver->isUnnamed()) {
            throw new InvalidArgumentException('Las notas de crédito y débito no admiten receptor innominado.');
        }
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            ...parent::toArray(),
            'note' => [
                'reason' => $this->reason->toArray(),
            ],
        ];
    }
}
