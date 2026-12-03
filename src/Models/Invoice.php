<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Models\Payment\Credit;
use DazzaDev\SifenXmlGenerator\Models\Payment\Payment;
use InvalidArgumentException;

/**
 * Electronic invoice (FE, iTiDE 1).
 */
class Invoice extends Document
{
    /**
     * Document type code
     */
    public const TYPE = 1;

    /**
     * Operation conditions
     */
    public const CASH = 1;

    public const CREDIT = 2;

    public CatalogItem $presenceIndicator;

    public CatalogItem $operationCondition;

    /**
     * @var Payment[]
     */
    public array $payments = [];

    public ?Credit $credit = null;

    /**
     * Invoice constructor
     */
    public function __construct(Environments $environment, array $data)
    {
        parent::__construct($environment, self::TYPE, $data);

        $this->presenceIndicator = new CatalogItem('indicadores-presencia', $data['presence_indicator'] ?? 1, $data['presence_indicator_description'] ?? null);
        $this->operationCondition = new CatalogItem('condiciones-operacion', $data['operation_condition'] ?? self::CASH);

        $payments = $data['payments'] ?? [];
        if ($payments === [] && $this->isCash()) {
            $payments = [['type' => 1, 'amount' => $this->totals->generalTotal, 'currency' => $this->currency->getCode(), 'exchange_rate' => $this->exchangeRate]];
        }

        foreach ($payments as $payment) {
            $this->payments[] = new Payment($payment);
        }

        if (! $this->isCash()) {
            $this->credit = new Credit($data['credit'] ?? throw new InvalidArgumentException("Falta 'credit' en una factura a crédito."));
        }
    }

    /**
     * Check if the operation is cash
     */
    public function isCash(): bool
    {
        return (int) $this->operationCondition->getCode() === self::CASH;
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            ...parent::toArray(),
            'invoice' => [
                'presence_indicator' => $this->presenceIndicator->toArray(),
            ],
            'operation_condition' => [
                'condition' => $this->operationCondition->toArray(),
                'payments' => array_map(fn (Payment $payment) => $payment->toArray(), $this->payments),
                'credit' => $this->credit?->toArray(),
            ],
        ];
    }
}
