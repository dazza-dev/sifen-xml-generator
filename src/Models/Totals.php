<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Support\Amount;

/**
 * Subtotals and totals of the DE (group F, gTotSub) calculated from its items.
 */
class Totals
{
    public string $exempt = '0';

    public string $exonerated = '0';

    public string $taxed5 = '0';

    public string $taxed10 = '0';

    public string $operationTotal = '0';

    public string $itemDiscounts = '0';

    public string $globalDiscounts = '0';

    public string $itemAdvances = '0';

    public string $globalAdvances = '0';

    public string $globalDiscountPercentage = '0';

    public string $rounding = '0';

    public string $generalTotal = '0';

    public string $iva5 = '0';

    public string $iva10 = '0';

    public string $ivaTotal = '0';

    public string $ivaBase5 = '0';

    public string $ivaBase10 = '0';

    public string $ivaBaseTotal = '0';

    public ?string $generalTotalGs = null;

    /**
     * Whether the IVA fields are informed (tax type IVA or IVA - Renta)
     */
    public bool $withIva;

    /**
     * Whether the subtotals by IVA affectation are informed (not in self-invoices)
     */
    public bool $withSubtotals;

    /**
     * Totals constructor
     *
     * @param  Item[]  $items
     * @param  int  $decimals  Decimals of the document currency
     * @param  string|null  $exchangeRate  Global exchange rate when the currency is not PYG
     * @param  string  $globalDiscountPercentage  Global discount over the unit prices (F010)
     */
    public function __construct(
        array $items,
        int $decimals,
        bool $withIva,
        int|float|string $rounding = 0,
        ?string $exchangeRate = null,
        bool $withSubtotals = true,
        string $globalDiscountPercentage = '0'
    ) {
        $this->withIva = $withIva;
        $this->withSubtotals = $withSubtotals;
        $round = fn (array $values) => Amount::round(Amount::sum($values), $decimals);
        $pick = fn (callable $filter, callable $value) => array_map($value, array_values(array_filter($items, $filter)));

        $partial5 = fn (Item $item) => $item->getAffectation() === Item::PARTIALLY_TAXED && $item->ivaRate === 5;
        $partial10 = fn (Item $item) => $item->getAffectation() === Item::PARTIALLY_TAXED && $item->ivaRate === 10;
        $baseWithIva = fn (Item $item) => Amount::sum([$item->ivaBase, $item->ivaAmount]);

        $this->exempt = $round([
            ...$pick(fn (Item $item) => $item->getAffectation() === Item::EXEMPT, fn (Item $item) => $item->total),
            ...$pick(fn (Item $item) => $item->getAffectation() === Item::PARTIALLY_TAXED, fn (Item $item) => $item->exemptBase),
        ]);
        $this->exonerated = $round($pick(fn (Item $item) => $item->getAffectation() === Item::EXONERATED, fn (Item $item) => $item->total));
        $this->taxed5 = $round([
            ...$pick(fn (Item $item) => $item->getAffectation() === Item::TAXED && $item->ivaRate === 5, fn (Item $item) => $item->total),
            ...$pick($partial5, $baseWithIva),
        ]);
        $this->taxed10 = $round([
            ...$pick(fn (Item $item) => $item->getAffectation() === Item::TAXED && $item->ivaRate === 10, fn (Item $item) => $item->total),
            ...$pick($partial10, $baseWithIva),
        ]);

        $this->operationTotal = $withSubtotals
            ? Amount::sum([$this->exempt, $this->exonerated, $this->taxed5, $this->taxed10])
            : $round(array_map(fn (Item $item) => $item->total, $items));
        $perQuantity = fn (callable $value) => $round(array_map(fn (Item $item) => Amount::mul($value($item), $item->quantity), $items));
        $this->itemDiscounts = $perQuantity(fn (Item $item) => $item->discount);
        $this->globalDiscounts = $perQuantity(fn (Item $item) => $item->globalDiscount);
        $this->itemAdvances = $perQuantity(fn (Item $item) => $item->advance);
        $this->globalAdvances = $perQuantity(fn (Item $item) => $item->globalAdvance);
        $this->globalDiscountPercentage = $globalDiscountPercentage;
        $this->rounding = Amount::from($rounding);
        $this->generalTotal = Amount::sub($this->operationTotal, $this->rounding);

        $this->iva5 = $round($pick(fn (Item $item) => $item->ivaRate === 5, fn (Item $item) => $item->ivaAmount));
        $this->iva10 = $round($pick(fn (Item $item) => $item->ivaRate === 10, fn (Item $item) => $item->ivaAmount));
        $this->ivaTotal = Amount::sum([$this->iva5, $this->iva10]);
        $this->ivaBase5 = $round($pick(fn (Item $item) => $item->ivaRate === 5, fn (Item $item) => $item->ivaBase));
        $this->ivaBase10 = $round($pick(fn (Item $item) => $item->ivaRate === 10, fn (Item $item) => $item->ivaBase));
        $this->ivaBaseTotal = Amount::sum([$this->ivaBase5, $this->ivaBase10]);

        if ($exchangeRate !== null) {
            $this->generalTotalGs = Amount::round(Amount::mul($this->generalTotal, $exchangeRate), 0);
        }
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'exempt' => Amount::format($this->exempt),
            'exonerated' => Amount::format($this->exonerated),
            'taxed_5' => Amount::format($this->taxed5),
            'taxed_10' => Amount::format($this->taxed10),
            'operation_total' => Amount::format($this->operationTotal),
            'item_discounts' => Amount::format($this->itemDiscounts),
            'global_item_discounts' => Amount::format($this->globalDiscounts),
            'item_advances' => Amount::format($this->itemAdvances),
            'global_advances' => Amount::format($this->globalAdvances),
            'global_discount_percentage' => Amount::format($this->globalDiscountPercentage),
            'total_discounts' => Amount::format(Amount::sum([$this->itemDiscounts, $this->globalDiscounts])),
            'total_advances' => Amount::format(Amount::sum([$this->itemAdvances, $this->globalAdvances])),
            'rounding' => Amount::format($this->rounding, 4),
            'general_total' => Amount::format($this->generalTotal),
            'with_iva' => $this->withIva,
            'with_subtotals' => $this->withSubtotals,
            'iva_5' => Amount::format($this->iva5),
            'iva_10' => Amount::format($this->iva10),
            'rounding_iva_5' => '0',
            'rounding_iva_10' => '0',
            'iva_total' => Amount::format($this->ivaTotal),
            'iva_base_5' => Amount::format($this->ivaBase5),
            'iva_base_10' => Amount::format($this->ivaBase10),
            'iva_base_total' => Amount::format($this->ivaBaseTotal),
            'general_total_gs' => $this->generalTotalGs === null ? null : Amount::format($this->generalTotalGs),
        ];
    }
}
