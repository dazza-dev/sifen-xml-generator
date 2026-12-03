<?php

namespace DazzaDev\SifenXmlGenerator\Models\Concerns;

use DazzaDev\SifenXmlGenerator\Models\CatalogItem;
use DazzaDev\SifenXmlGenerator\Models\Payment\Credit;
use DazzaDev\SifenXmlGenerator\Models\Payment\Payment;
use InvalidArgumentException;

/**
 * Operation condition (group E7, gCamCond) of invoices and self-invoices.
 */
trait HasOperationCondition
{
    public CatalogItem $operationCondition;

    /**
     * @var Payment[]
     */
    public array $payments = [];

    public ?Credit $credit = null;

    /**
     * Set condition, payments and credit; a cash operation without payments is paid in cash for the total
     */
    protected function setOperationCondition(array $data): void
    {
        $this->operationCondition = new CatalogItem('condiciones-operacion', $data['operation_condition'] ?? 1);

        $payments = $data['payments'] ?? [];
        if ($payments === [] && $this->isCash()) {
            $payments = [[
                'type' => 1,
                'amount' => $this->totals->generalTotal,
                'currency' => $this->currency->getCode(),
                'exchange_rate' => $this->exchangeRate,
            ]];
        }

        foreach ($payments as $payment) {
            $this->payments[] = new Payment($payment);
        }

        if (! $this->isCash()) {
            $this->credit = new Credit($data['credit'] ?? throw new InvalidArgumentException("Falta 'credit' en una operación a crédito."));
        }
    }

    /**
     * Check if the operation is cash
     */
    public function isCash(): bool
    {
        return (int) $this->operationCondition->getCode() === 1;
    }

    /**
     * Get the operation condition as an array
     */
    protected function operationConditionToArray(): array
    {
        return [
            'condition' => $this->operationCondition->toArray(),
            'payments' => array_map(fn (Payment $payment) => $payment->toArray(), $this->payments),
            'credit' => $this->credit?->toArray(),
        ];
    }
}
