<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Support\Amount;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use InvalidArgumentException;

/**
 * Line item of the DE (group E8, gCamItem) with its value and IVA calculation.
 */
class Item
{
    /**
     * IVA affectations
     */
    public const TAXED = 1;

    public const EXONERATED = 2;

    public const EXEMPT = 3;

    public const PARTIALLY_TAXED = 4;

    /**
     * First item description required by the SIFEN test guide
     */
    public const TEST_DESCRIPTION = 'DOCUMENTO ELECTRÓNICO SIN VALOR COMERCIAL NI FISCAL - GENERADO EN AMBIENTE DE PRUEBA';

    public string $code;

    public string $description;

    public CatalogItem $unit;

    public string $quantity;

    public string $unitPrice;

    public string $discount;

    /**
     * Global discount per unit (EA004)
     */
    public string $globalDiscount;

    /**
     * Particular advance per unit (EA006)
     */
    public string $advance;

    /**
     * Global advance per unit (EA007)
     */
    public string $globalAdvance;

    /**
     * CDC of the advance invoice (E719)
     */
    public ?string $advanceCdc = null;

    public ?string $info = null;

    public CatalogItem $ivaAffectation;

    public int $ivaRate;

    public string $ivaProportion;

    /**
     * Price times quantity (E727)
     */
    public string $grossTotal;

    /**
     * Item total after discounts (EA008)
     */
    public string $total;

    /**
     * IVA taxable base (E735)
     */
    public string $ivaBase = '0';

    /**
     * IVA amount (E736)
     */
    public string $ivaAmount = '0';

    /**
     * Exempt base of a partially taxed item (E737)
     */
    public string $exemptBase = '0';

    /**
     * Decimals used for the IVA amounts
     */
    private int $decimals;

    /**
     * Item constructor
     *
     * @param  int  $decimals  Decimals used for the IVA amounts of the document currency
     */
    public function __construct(array $data, int $decimals)
    {
        $this->decimals = $decimals;
        $this->code = (string) $data['code'];
        $this->description = $data['description'];
        $this->unit = new CatalogItem('unidades-medida', $data['unit'] ?? 77);
        $this->quantity = Amount::from($data['quantity']);
        $this->unitPrice = Amount::from($data['unit_price']);
        $this->discount = Amount::from($data['discount'] ?? 0);
        $this->globalDiscount = Amount::from($data['global_discount'] ?? 0);
        $this->advance = Amount::from($data['advance'] ?? 0);
        $this->globalAdvance = Amount::from($data['global_advance'] ?? 0);
        $this->advanceCdc = $data['advance_cdc'] ?? null;
        $this->info = $data['info'] ?? null;

        if ($this->advanceCdc !== null && ! Cdc::isValid($this->advanceCdc)) {
            throw new InvalidArgumentException("El CDC del anticipo del ítem {$this->code} no es válido.");
        }

        $affectation = (int) ($data['iva_affectation'] ?? self::TAXED);
        $this->ivaAffectation = new CatalogItem('afectaciones-iva', $affectation);
        $this->ivaRate = $this->isTaxed() ? (int) ($data['iva_rate'] ?? 10) : 0;
        $this->ivaProportion = Amount::from(match ($affectation) {
            self::TAXED => 100,
            self::PARTIALLY_TAXED => $data['iva_proportion'] ?? throw new InvalidArgumentException("Falta 'iva_proportion' en el ítem {$this->code} gravado parcial."),
            default => 0,
        });

        if ($this->isTaxed() && ! in_array($this->ivaRate, [5, 10], true)) {
            throw new InvalidArgumentException("La tasa de IVA del ítem {$this->code} debe ser 5 o 10.");
        }

        if (! Amount::isPositive($this->quantity)) {
            throw new InvalidArgumentException("La cantidad del ítem {$this->code} debe ser mayor a cero.");
        }

        $this->calculate();

        if (Amount::isNegative($this->total)) {
            throw new InvalidArgumentException("Los descuentos y anticipos del ítem {$this->code} superan su precio.");
        }
    }

    /**
     * Check if the item has discounts or advances
     */
    public function hasReductions(): bool
    {
        return Amount::isPositive(Amount::sum([$this->discount, $this->globalDiscount, $this->advance, $this->globalAdvance]));
    }

    /**
     * Check if the item pays IVA, fully or partially
     */
    public function isTaxed(): bool
    {
        return in_array((int) $this->ivaAffectation->getCode(), [self::TAXED, self::PARTIALLY_TAXED], true);
    }

    /**
     * Get the IVA affectation code
     */
    public function getAffectation(): int
    {
        return (int) $this->ivaAffectation->getCode();
    }

    /**
     * Calculate totals and IVA with the formulas of MT E8 and NT 013
     */
    private function calculate(): void
    {
        $this->grossTotal = Amount::mul($this->unitPrice, $this->quantity);
        $reductions = Amount::sum([$this->discount, $this->globalDiscount, $this->advance, $this->globalAdvance]);
        $this->total = Amount::mul(Amount::sub($this->unitPrice, $reductions), $this->quantity);

        if (! $this->isTaxed()) {
            return;
        }

        $rate = (string) $this->ivaRate;
        $divisor = Amount::sum(['10000', Amount::mul($rate, $this->ivaProportion)]);
        $base = Amount::div(Amount::mul(Amount::mul('100', $this->total), $this->ivaProportion), $divisor);

        $this->ivaBase = Amount::round($base, $this->decimals);
        $this->ivaAmount = Amount::round(Amount::div(Amount::mul($base, $rate), '100'), $this->decimals);

        if ($this->getAffectation() === self::PARTIALLY_TAXED) {
            $exempt = Amount::sub('100', $this->ivaProportion);
            $this->exemptBase = Amount::round(Amount::div(Amount::mul(Amount::mul('100', $this->total), $exempt), $divisor), $this->decimals);
        }
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        $discountPercentage = Amount::isPositive($this->discount) && Amount::isPositive($this->unitPrice)
            ? Amount::format(Amount::div(Amount::mul($this->discount, '100'), $this->unitPrice))
            : null;

        return [
            'code' => $this->code,
            'description' => $this->description,
            'unit' => $this->unit->toArray(),
            'quantity' => Amount::format($this->quantity),
            'unit_price' => Amount::format($this->unitPrice),
            'gross_total' => Amount::format($this->grossTotal),
            'discount' => Amount::format($this->discount),
            'discount_percentage' => $discountPercentage,
            'global_discount' => Amount::format($this->globalDiscount),
            'advance' => Amount::format($this->advance),
            'global_advance' => Amount::format($this->globalAdvance),
            'advance_cdc' => $this->advanceCdc,
            'total' => Amount::format($this->total),
            'info' => $this->info,
            'iva' => [
                'affectation' => $this->ivaAffectation->toArray(),
                'proportion' => Amount::format($this->ivaProportion),
                'rate' => $this->ivaRate,
                'base' => Amount::format($this->ivaBase),
                'amount' => Amount::format($this->ivaAmount),
                'exempt_base' => Amount::format($this->exemptBase),
            ],
        ];
    }
}
