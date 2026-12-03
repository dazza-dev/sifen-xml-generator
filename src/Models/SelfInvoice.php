<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Models\Concerns\HasOperationCondition;
use DazzaDev\SifenXmlGenerator\Support\Amount;
use InvalidArgumentException;

/**
 * Electronic self-invoice (AFE, iTiDE 4): the issuer documents a purchase from a non-taxpayer or a foreigner.
 */
class SelfInvoice extends Document
{
    use HasOperationCondition;

    /**
     * Document type code
     */
    public const TYPE = 4;

    public Seller $seller;

    /**
     * SelfInvoice constructor
     */
    public function __construct(Environments $environment, array $data)
    {
        if (($data['currency'] ?? 'PYG') !== 'PYG') {
            throw new InvalidArgumentException('La autofactura solo admite moneda PYG.');
        }

        if ((int) ($data['operation_condition'] ?? 1) !== 1) {
            throw new InvalidArgumentException('La autofactura solo admite condición de operación contado.');
        }

        $data['receiver'] = $this->receiverFromIssuer($data['issuer'] ?? []);

        parent::__construct($environment, self::TYPE, $data);

        foreach ($this->items as $item) {
            if (Amount::isPositive($item->discount)) {
                throw new InvalidArgumentException("La autofactura no admite descuentos (ítem {$item->code}).");
            }
        }

        $this->seller = new Seller($data['seller'] ?? throw new InvalidArgumentException("Falta 'seller' en la autofactura."));
        $this->setOperationCondition($data);
    }

    /**
     * The receiver of a self-invoice is the issuer itself, as a taxpayer in a B2C operation
     */
    private function receiverFromIssuer(array $issuer): array
    {
        return [
            'nature' => Receiver::TAXPAYER,
            'operation_type' => Receiver::CONSUMER_OPERATION,
            'taxpayer_type' => $issuer['taxpayer_type'] ?? null,
            'ruc' => $issuer['ruc'] ?? null,
            'name' => $issuer['name'] ?? null,
            'address' => $issuer['address'] ?? null,
            'house_number' => $issuer['house_number'] ?? null,
            'city' => $issuer['city'] ?? null,
            'phone' => $issuer['phone'] ?? null,
            'email' => $issuer['email'] ?? null,
        ];
    }

    /**
     * Self-invoices only accept one electronic certificate as associated document
     */
    protected function validateAssociatedDocuments(): void
    {
        if (count($this->associatedDocuments) !== 1
            || (int) $this->associatedDocuments[0]->type->getCode() !== AssociatedDocument::CERTIFICATE) {
            throw new InvalidArgumentException('La autofactura debe tener una única constancia electrónica asociada.');
        }
    }

    /**
     * Self-invoices do not inform IVA totals
     */
    public function hasIva(): bool
    {
        return false;
    }

    /**
     * Self-invoices do not inform the IVA group per item
     */
    public function hasItemIva(): bool
    {
        return false;
    }

    /**
     * Self-invoices do not inform subtotals by IVA affectation
     */
    public function hasSubtotals(): bool
    {
        return false;
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            ...parent::toArray(),
            'self_invoice' => [
                'seller' => $this->seller->toArray(),
            ],
            'operation_condition' => $this->operationConditionToArray(),
        ];
    }
}
