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
        unset($data['transaction_type']);

        parent::__construct($environment, $documentType, $data);

        $this->reason = new CatalogItem('motivos-emision', $data['reason'] ?? throw new InvalidArgumentException("Falta 'reason' (motivo de emisión) en la nota."));

        if ($this->receiver->isUnnamed()) {
            throw new InvalidArgumentException('Las notas de crédito y débito no admiten receptor innominado.');
        }
    }

    /**
     * Notes accept a single associated document and it must be an invoice
     */
    protected function validateAssociatedDocuments(): void
    {
        if (count($this->associatedDocuments) !== 1) {
            throw new InvalidArgumentException('La nota debe tener un único documento asociado.');
        }

        $document = $this->associatedDocuments[0];
        $isInvoice = match ((int) $document->type->getCode()) {
            AssociatedDocument::ELECTRONIC => str_starts_with((string) $document->cdc, '01'),
            AssociatedDocument::PRINTED => $document->printed['document_type']['code'] === '1',
            default => false,
        };

        if (! $isInvoice) {
            throw new InvalidArgumentException('El documento asociado a una nota debe ser una factura.');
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
