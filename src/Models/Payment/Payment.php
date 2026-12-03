<?php

namespace DazzaDev\SifenXmlGenerator\Models\Payment;

use DazzaDev\SifenXmlGenerator\Models\CatalogItem;
use DazzaDev\SifenXmlGenerator\Models\Ruc;
use DazzaDev\SifenXmlGenerator\Support\Amount;
use InvalidArgumentException;

/**
 * Cash or initial payment of the operation (group E7.1, gPaConEIni).
 */
class Payment
{
    /**
     * Payment types that require extra groups
     */
    public const CHECK = 2;

    public const CREDIT_CARD = 3;

    public const DEBIT_CARD = 4;

    public CatalogItem $type;

    public string $amount;

    public CatalogItem $currency;

    public ?string $exchangeRate = null;

    public ?array $card = null;

    public ?array $check = null;

    /**
     * Payment constructor
     */
    public function __construct(array $data)
    {
        $this->type = new CatalogItem('tipos-pago', $data['type'], $data['type_description'] ?? null);
        $this->amount = Amount::from($data['amount']);
        $this->currency = new CatalogItem('monedas', $data['currency'] ?? 'PYG');

        if ($this->currency->getCode() !== 'PYG') {
            $this->exchangeRate = Amount::format(Amount::from($data['exchange_rate'] ?? throw new InvalidArgumentException('Falta el tipo de cambio del pago en moneda extranjera.')), 4);
        }

        $type = (int) $this->type->getCode();

        if (in_array($type, [self::CREDIT_CARD, self::DEBIT_CARD], true)) {
            $this->card = $this->buildCard($data['card'] ?? throw new InvalidArgumentException("Falta 'card' en el pago con tarjeta."));
        }

        if ($type === self::CHECK) {
            $check = $data['check'] ?? throw new InvalidArgumentException("Falta 'check' en el pago con cheque.");
            $this->check = [
                'number' => str_pad((string) $check['number'], 8, '0', STR_PAD_LEFT),
                'bank' => $check['bank'],
            ];
        }
    }

    /**
     * Build the card group (gPagTarCD)
     */
    private function buildCard(array $card): array
    {
        $brand = new CatalogItem('denominaciones-tarjeta', $card['brand'], $card['brand_description'] ?? null);
        $processing = new CatalogItem('formas-procesamiento-pago', $card['processing'] ?? 1);
        $ruc = isset($card['processor_ruc']) ? new Ruc($card['processor_ruc']) : null;

        return [
            'brand' => $brand->toArray(),
            'processor_name' => $card['processor_name'] ?? null,
            'processor_ruc' => $ruc?->toArray(),
            'processing' => $processing->toArray(),
            'authorization_code' => $card['authorization_code'] ?? null,
            'holder_name' => $card['holder_name'] ?? null,
            'last_digits' => $card['last_digits'] ?? null,
        ];
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->toArray(),
            'amount' => Amount::format($this->amount, 4),
            'currency' => [
                'code' => $this->currency->getCode(),
                'name' => $this->currency->getShortName(20),
            ],
            'exchange_rate' => $this->exchangeRate,
            'card' => $this->card,
            'check' => $this->check,
        ];
    }
}
