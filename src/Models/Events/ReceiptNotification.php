<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

use DazzaDev\SifenXmlGenerator\Support\Amount;
use DazzaDev\SifenXmlGenerator\Support\Date;

/**
 * Receipt notification of a DE/DTE by its receiver (rGeVeNotRec).
 */
class ReceiptNotification extends Event
{
    public string $cdc;

    public string $emissionDate;

    public string $receiptDate;

    public EventReceiver $receiver;

    public string $totalGs;

    /**
     * ReceiptNotification constructor
     */
    public function __construct(array $data)
    {
        parent::__construct($data);

        $this->cdc = $this->requireCdc($data);
        $this->emissionDate = Date::format($this->require($data, 'emission_date'));
        $this->receiptDate = Date::format($this->require($data, 'receipt_date'));
        $this->receiver = new EventReceiver($this->require($data, 'receiver'));
        $this->totalGs = Amount::format(Amount::from($this->require($data, 'total_gs')));
    }

    /**
     * Template name of the event group
     */
    public function getGroup(): string
    {
        return 'receipt-notification';
    }

    /**
     * Data of the event group
     */
    protected function getData(): array
    {
        return [
            'cdc' => $this->cdc,
            'emission_date' => $this->emissionDate,
            'receipt_date' => $this->receiptDate,
            'receiver' => $this->receiver->toArray(),
            'total_gs' => $this->totalGs,
        ];
    }
}
