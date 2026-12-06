<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Support\Amount;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use DazzaDev\SifenXmlGenerator\Support\Date;
use DazzaDev\SifenXmlGenerator\Support\SecurityCode;
use InvalidArgumentException;

/**
 * Common data of every electronic document (groups A, B, C, D, E8 and F).
 */
class Document
{
    /**
     * SIFEN time zone
     */
    public const TIMEZONE = 'America/Asuncion';

    /**
     * Unnamed receivers are not allowed from this total in guaraníes (NT 024)
     */
    public const UNNAMED_LIMIT = '7000000';

    /**
     * Tax types that inform IVA (IVA, IVA - Renta)
     */
    private const IVA_TAX_TYPES = [1, 5];

    /**
     * Tax types that inform the IVA group per item (IVA, Renta, Ninguno, IVA - Renta)
     */
    private const ITEM_IVA_TAX_TYPES = [1, 3, 4, 5];

    /**
     * Document types that may inform a fused RUC in associated documents (NT 023)
     */
    private const FUSED_RUC_TYPES = [5, 6, 7];

    public Environments $environment;

    public CatalogItem $documentType;

    public CatalogItem $emissionType;

    public string $securityCode;

    public string $signatureDate;

    public string $date;

    public ?string $issuerInfo = null;

    public ?string $fiscalInfo = null;

    public Stamp $stamp;

    public string $number;

    public ?CatalogItem $transactionType = null;

    public CatalogItem $taxType;

    public CatalogItem $currency;

    public ?CatalogItem $exchangeRateCondition = null;

    public ?string $exchangeRate = null;

    /**
     * Global discount over the unit price of every item (F010)
     */
    public string $globalDiscountPercentage = '0';

    public ?CatalogItem $advanceCondition = null;

    /**
     * @var CatalogItem[]
     */
    public array $obligations = [];

    public Issuer $issuer;

    public Receiver $receiver;

    /**
     * @var Item[]
     */
    public array $items = [];

    public Totals $totals;

    /**
     * @var AssociatedDocument[]
     */
    public array $associatedDocuments = [];

    public string $cdc;

    /**
     * Document constructor
     */
    public function __construct(Environments $environment, int $documentType, array $data)
    {
        $this->environment = $environment;
        $this->documentType = new CatalogItem('tipos-documento', $documentType);
        $this->emissionType = new CatalogItem('tipos-emision', $data['emission_type'] ?? 1);
        $this->date = Date::format($data['date']);
        $this->signatureDate = Date::format($data['signature_date'] ?? 'now');
        $this->issuerInfo = $data['issuer_info'] ?? null;
        $this->fiscalInfo = $data['fiscal_info'] ?? null;

        $this->stamp = new Stamp($data['stamp']);
        $this->number = str_pad((string) $data['number'], 7, '0', STR_PAD_LEFT);
        $this->securityCode = isset($data['security_code'])
            ? str_pad((string) $data['security_code'], 9, '0', STR_PAD_LEFT)
            : SecurityCode::generate($this->number);

        if (isset($data['transaction_type'])) {
            $this->transactionType = new CatalogItem('tipos-transaccion', $data['transaction_type']);
        }

        $this->taxType = new CatalogItem('tipos-impuesto-afectado', $data['tax_type'] ?? 1);
        $this->setCurrency($data);

        $this->issuer = new Issuer($data['issuer']);
        $this->receiver = new Receiver($data['receiver']);

        if (empty($data['items'])) {
            throw new InvalidArgumentException('El documento debe tener al menos un ítem.');
        }

        $this->setReductions($data);
        $this->setObligations($data['obligations'] ?? []);

        foreach ($data['items'] as $item) {
            $this->items[] = new Item($this->prepareItem($item), $this->getDecimals());
        }

        $this->totals = new Totals(
            $this->items,
            $this->getDecimals(),
            $this->hasIva(),
            $data['rounding'] ?? 0,
            $this->exchangeRate,
            $this->hasSubtotals(),
            $this->globalDiscountPercentage
        );

        $this->setAssociatedDocuments($data['associated_documents'] ?? []);
        $this->validateUnnamedReceiver();
        $this->cdc = $this->buildCdc();
    }

    /**
     * Set the global discount percentage and the advance condition
     */
    private function setReductions(array $data): void
    {
        $this->globalDiscountPercentage = Amount::from($data['global_discount_percentage'] ?? 0);

        if (Amount::isNegative($this->globalDiscountPercentage) || bccomp($this->globalDiscountPercentage, '100', Amount::SCALE) >= 0) {
            throw new InvalidArgumentException("'global_discount_percentage' debe estar entre 0 y 100.");
        }

        if (isset($data['advance_condition'])) {
            $this->advanceCondition = new CatalogItem('condiciones-anticipo', $data['advance_condition']);
        }
    }

    /**
     * Set the affected obligations (NT 018)
     */
    private function setObligations(array $codes): void
    {
        if (count($codes) > 11) {
            throw new InvalidArgumentException('Se admiten hasta 11 obligaciones afectadas.');
        }

        foreach ($codes as $code) {
            $this->obligations[] = new CatalogItem('obligaciones-afectadas', $code);
        }
    }

    /**
     * Apply the global discount to an item and place its advance as global or particular
     */
    private function prepareItem(array $item): array
    {
        $unitPrice = Amount::from($item['unit_price'] ?? 0);
        $item['global_discount'] = Amount::format(Amount::div(Amount::mul($unitPrice, $this->globalDiscountPercentage), '100'));
        unset($item['global_advance']);

        if (! Amount::isPositive(Amount::from($item['advance'] ?? 0))) {
            return $item;
        }

        $condition = $this->advanceCondition ?? throw new InvalidArgumentException("Falta 'advance_condition' (1 global, 2 por ítem) cuando hay anticipos.");

        if ((int) $condition->getCode() === 1) {
            $item['global_advance'] = $item['advance'];
            unset($item['advance']);
        }

        return $item;
    }

    /**
     * Set associated documents (0 to 99) and check they belong to the issuer
     */
    private function setAssociatedDocuments(array $documents): void
    {
        if (count($documents) > 99) {
            throw new InvalidArgumentException('Se admiten hasta 99 documentos asociados.');
        }

        $allowsFusedRuc = in_array((int) $this->documentType->getCode(), self::FUSED_RUC_TYPES, true);

        foreach ($documents as $data) {
            $document = new AssociatedDocument($data);

            if ($document->fusedRuc !== null && ! $allowsFusedRuc) {
                throw new InvalidArgumentException('El RUC fusionado solo se informa en notas de crédito, débito y remisión.');
            }

            $cdcRuc = $document->getCdcRuc();
            $validRucs = array_filter([$this->issuer->ruc->number, $document->fusedRuc?->number]);

            if ($cdcRuc !== null && ! in_array($cdcRuc, $validRucs, true)) {
                throw new InvalidArgumentException("El CDC asociado {$document->cdc} no corresponde al RUC del emisor.");
            }

            $this->associatedDocuments[] = $document;
        }

        $this->validateAssociatedDocuments();
    }

    /**
     * Check the associated documents allowed by the document type
     */
    protected function validateAssociatedDocuments(): void
    {
        foreach ($this->associatedDocuments as $document) {
            if ((int) $document->type->getCode() === AssociatedDocument::CERTIFICATE) {
                throw new InvalidArgumentException('La constancia electrónica solo se asocia a una autofactura.');
            }
        }
    }

    /**
     * Check if the totals inform subtotals by IVA affectation
     */
    public function hasSubtotals(): bool
    {
        return true;
    }

    /**
     * Set currency and global exchange rate
     */
    private function setCurrency(array $data): void
    {
        $this->currency = new CatalogItem('monedas', $data['currency'] ?? 'PYG');

        if ($this->isGuarani()) {
            return;
        }

        $this->exchangeRateCondition = new CatalogItem('condiciones-tipo-cambio', $data['exchange_rate_condition'] ?? 1);

        if ((int) $this->exchangeRateCondition->getCode() !== 1) {
            throw new InvalidArgumentException('Solo se soporta tipo de cambio global (exchange_rate_condition = 1).');
        }

        $this->exchangeRate = Amount::format(Amount::from($data['exchange_rate'] ?? throw new InvalidArgumentException("Falta 'exchange_rate' para la moneda {$this->currency->getCode()}.")), 4);
    }

    /**
     * Build the CDC of the document
     */
    private function buildCdc(): string
    {
        return Cdc::build(
            (int) $this->documentType->getCode(),
            $this->issuer->ruc->number,
            $this->issuer->ruc->checkDigit,
            $this->stamp->establishment,
            $this->stamp->emissionPoint,
            $this->number,
            (int) $this->issuer->taxpayerType->getCode(),
            str_replace('-', '', substr($this->date, 0, 10)),
            (int) $this->emissionType->getCode(),
            $this->securityCode
        );
    }

    /**
     * Reject unnamed receivers from the NT 024 limit
     */
    private function validateUnnamedReceiver(): void
    {
        if (! $this->receiver->isUnnamed()) {
            return;
        }

        $totalGs = $this->totals->generalTotalGs ?? $this->totals->generalTotal;

        if (bccomp($totalGs, self::UNNAMED_LIMIT, Amount::SCALE) >= 0) {
            throw new InvalidArgumentException('No se permite receptor innominado cuando el total es igual o mayor a 7.000.000 Gs.');
        }
    }

    /**
     * Check if the currency is the guaraní
     */
    public function isGuarani(): bool
    {
        return $this->currency->getCode() === 'PYG';
    }

    /**
     * Decimals used for amounts in the document currency
     */
    public function getDecimals(): int
    {
        return $this->isGuarani() ? 0 : 2;
    }

    /**
     * Check if the document informs IVA totals
     */
    public function hasIva(): bool
    {
        return in_array((int) $this->taxType->getCode(), self::IVA_TAX_TYPES, true);
    }

    /**
     * Check if items inform the IVA group
     */
    public function hasItemIva(): bool
    {
        return in_array((int) $this->taxType->getCode(), self::ITEM_IVA_TAX_TYPES, true);
    }

    /**
     * Get CDC check digit
     */
    public function getCdcCheckDigit(): string
    {
        return substr($this->cdc, -1);
    }

    /**
     * Get document number as shown on the KuDE (001-001-0000001)
     */
    public function getDocumentNumber(): string
    {
        return $this->stamp->establishment.'-'.$this->stamp->emissionPoint.'-'.$this->number;
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        $issuer = $this->issuer->toArray();
        $items = array_map(fn (Item $item) => $item->toArray(), $this->items);

        if ($this->environment->isTest()) {
            $issuer['name'] = Issuer::TEST_NAME;
            $items[0]['description'] = Item::TEST_DESCRIPTION;
        }

        return [
            'cdc' => $this->cdc,
            'cdc_check_digit' => $this->getCdcCheckDigit(),
            'signature_date' => $this->signatureDate,
            'emission_type' => $this->emissionType->toArray(),
            'security_code' => $this->securityCode,
            'issuer_info' => $this->issuerInfo,
            'fiscal_info' => $this->fiscalInfo,
            'document_type' => $this->documentType->toArray(),
            'stamp' => $this->stamp->toArray(),
            'number' => $this->number,
            'date' => $this->date,
            'transaction_type' => $this->transactionType?->toArray(),
            'tax_type' => $this->taxType->toArray(),
            'currency' => [
                'code' => $this->currency->getCode(),
                'name' => $this->currency->getShortName(20),
            ],
            'exchange_rate_condition' => $this->exchangeRateCondition?->toArray(),
            'exchange_rate' => $this->exchangeRate,
            'advance_condition' => $this->advanceCondition?->toArray(),
            'obligations' => array_map(fn (CatalogItem $obligation) => $obligation->toArray(), $this->obligations),
            'issuer' => $issuer,
            'receiver' => $this->receiver->toArray(),
            'items' => $items,
            'item_iva' => $this->hasItemIva(),
            'totals' => $this->totals->toArray(),
            'associated_documents' => array_map(fn (AssociatedDocument $document) => $document->toArray(), $this->associatedDocuments),
        ];
    }
}
