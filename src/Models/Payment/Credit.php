<?php

namespace DazzaDev\SifenXmlGenerator\Models\Payment;

use DazzaDev\SifenXmlGenerator\Models\CatalogItem;
use DazzaDev\SifenXmlGenerator\Support\Amount;
use InvalidArgumentException;

/**
 * Credit terms of the operation (group E7.2, gPagCred).
 */
class Credit
{
    /**
     * Credit conditions
     */
    public const TERM = 1;

    public const INSTALLMENTS = 2;

    public CatalogItem $condition;

    public ?string $term = null;

    public ?int $installmentsCount = null;

    public ?string $downPayment = null;

    /**
     * @var array<int, array{currency: array, amount: string, due_date: ?string}>
     */
    public array $installments = [];

    /**
     * Credit constructor
     */
    public function __construct(array $data)
    {
        $this->condition = new CatalogItem('condiciones-credito', $data['condition']);

        if (isset($data['down_payment'])) {
            $this->downPayment = Amount::format(Amount::from($data['down_payment']), 4);
        }

        if ((int) $this->condition->getCode() === self::TERM) {
            $this->term = $data['term'] ?? throw new InvalidArgumentException("Falta 'term' (plazo) en el crédito.");

            return;
        }

        foreach ($data['installments'] ?? [] as $installment) {
            $currency = new CatalogItem('monedas', $installment['currency'] ?? 'PYG');
            $this->installments[] = [
                'currency' => ['code' => $currency->getCode(), 'name' => $currency->getShortName(20)],
                'amount' => Amount::format(Amount::from($installment['amount']), 4),
                'due_date' => $installment['due_date'] ?? null,
            ];
        }

        $this->installmentsCount = (int) ($data['installments_count'] ?? count($this->installments));

        if ($this->installmentsCount < 1) {
            throw new InvalidArgumentException("Falta 'installments_count' (cantidad de cuotas) en el crédito.");
        }
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'condition' => $this->condition->toArray(),
            'term' => $this->term,
            'installments_count' => $this->installmentsCount,
            'down_payment' => $this->downPayment,
            'installments' => $this->installments,
        ];
    }
}
