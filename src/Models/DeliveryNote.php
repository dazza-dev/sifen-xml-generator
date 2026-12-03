<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Support\Amount;
use InvalidArgumentException;

/**
 * Electronic delivery note (NRE, iTiDE 7): transfer of goods without amounts or taxes.
 */
class DeliveryNote extends Document
{
    /**
     * Document type code
     */
    public const TYPE = 7;

    /**
     * Reason "Traslado por ventas", which requires an associated invoice or the future invoice date
     */
    public const SALES_REASON = 1;

    /**
     * Reason "Importación", which requires the import dispatch number
     */
    public const IMPORT_REASON = 5;

    /**
     * Reason "Traslado entre locales de la empresa", whose receiver is the issuer
     */
    public const INTERNAL_REASON = 7;

    /**
     * Reason "Otro", described by the issuer
     */
    public const OTHER_REASON = 99;

    public CatalogItem $reason;

    public CatalogItem $responsible;

    public int $km;

    public ?string $futureInvoiceDate = null;

    public ?string $freightCost = null;

    public Transport $transport;

    /**
     * DeliveryNote constructor
     */
    public function __construct(Environments $environment, array $data)
    {
        unset($data['transaction_type']);
        $data['items'] = array_map(fn (array $item) => ['unit_price' => 0, ...$item], $data['items'] ?? []);

        parent::__construct($environment, self::TYPE, $data);

        if ($this->receiver->isUnnamed()) {
            throw new InvalidArgumentException('La nota de remisión no admite receptor innominado.');
        }

        $reason = (int) ($data['reason'] ?? throw new InvalidArgumentException("Falta 'reason' (motivo de emisión) en la nota de remisión."));
        $description = $reason === self::OTHER_REASON
            ? ($data['reason_description'] ?? throw new InvalidArgumentException("Falta 'reason_description' para el motivo 99 (Otro)."))
            : null;

        $this->reason = new CatalogItem('motivos-emision-remision', $reason, $description);
        $this->responsible = new CatalogItem('responsables-emision-remision', $data['responsible'] ?? throw new InvalidArgumentException("Falta 'responsible' (responsable de la emisión) en la nota de remisión."));
        $this->km = (int) ($data['km'] ?? throw new InvalidArgumentException("Falta 'km' (kilómetros estimados del recorrido) en la nota de remisión."));
        $this->futureInvoiceDate = $data['future_invoice_date'] ?? null;
        $this->freightCost = isset($data['freight_cost']) ? Amount::format(Amount::from($data['freight_cost'])) : null;

        if ($this->km < 1 || $this->km > 99999) {
            throw new InvalidArgumentException("'km' debe estar entre 1 y 99999.");
        }

        if ($reason === self::SALES_REASON && $this->associatedDocuments === [] && $this->futureInvoiceDate === null) {
            throw new InvalidArgumentException("Falta 'future_invoice_date' (fecha futura de emisión de la factura): es obligatoria en un traslado por ventas sin documentos asociados.");
        }

        if ($this->futureInvoiceDate !== null && substr($this->futureInvoiceDate, 0, 7) > substr($this->date, 0, 7)) {
            throw new InvalidArgumentException("El mes de 'future_invoice_date' no puede ser posterior al mes de emisión de la nota de remisión.");
        }

        if ($reason === self::INTERNAL_REASON && $this->receiver->ruc?->number !== $this->issuer->ruc->number) {
            throw new InvalidArgumentException('En un traslado entre locales de la empresa el RUC del receptor debe ser el del emisor.');
        }

        $this->transport = new Transport($data['transport'] ?? throw new InvalidArgumentException("Falta 'transport' en la nota de remisión."));
        $this->validateTransport($reason);
    }

    /**
     * Check the transport data the delivery note requires
     */
    private function validateTransport(int $reason): void
    {
        $transport = $this->transport;

        $missing = match (true) {
            $transport->type === null => 'type',
            $transport->startDate === null => 'start_date',
            $transport->departure === null => 'departure',
            $transport->deliveries === [] => 'deliveries',
            $transport->vehicles === [] => 'vehicles',
            $transport->carrier === null && ! $transport->carrierIsOptional() => 'carrier',
            $reason === self::IMPORT_REASON && $transport->importDispatchNumber === null => 'import_dispatch_number',
            default => null,
        };

        if ($missing !== null) {
            throw new InvalidArgumentException("Falta 'transport.{$missing}' en la nota de remisión.");
        }
    }

    /**
     * Delivery notes only associate electronic or printed invoices
     */
    protected function validateAssociatedDocuments(): void
    {
        foreach ($this->associatedDocuments as $document) {
            $isInvoice = match ((int) $document->type->getCode()) {
                AssociatedDocument::ELECTRONIC => str_starts_with((string) $document->cdc, '01'),
                AssociatedDocument::PRINTED => $document->printed['document_type']['code'] === '1',
                default => false,
            };

            if (! $isInvoice) {
                throw new InvalidArgumentException('Los documentos asociados a una nota de remisión deben ser facturas.');
            }
        }
    }

    /**
     * Delivery notes do not inform IVA totals
     */
    public function hasIva(): bool
    {
        return false;
    }

    /**
     * Delivery notes do not inform the IVA group per item
     */
    public function hasItemIva(): bool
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
            'delivery_note' => [
                'reason' => $this->reason->toArray(),
                'responsible' => $this->responsible->toArray(),
                'km' => $this->km,
                'future_invoice_date' => $this->futureInvoiceDate,
                'freight_cost' => $this->freightCost,
            ],
            'transport' => $this->transport->toArray(),
        ];
    }
}
