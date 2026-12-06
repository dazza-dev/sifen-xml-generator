<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

use DazzaDev\SifenXmlGenerator\Models\Receiver;
use InvalidArgumentException;

/**
 * Nomination of the receiver of an invoice issued to an unnamed receiver (rGEveNom, NT 014).
 */
class Nomination extends Event
{
    public string $cdc;

    public string $reason;

    public Receiver $receiver;

    /**
     * Nomination constructor
     */
    public function __construct(array $data)
    {
        parent::__construct($data);

        $this->cdc = $this->requireCdc($data);

        if (! str_starts_with($this->cdc, '01')) {
            throw new InvalidArgumentException('La nominación solo se aplica a facturas electrónicas.');
        }

        $this->reason = $this->require($data, 'reason');
        $this->receiver = new Receiver($this->require($data, 'receiver'));

        if ($this->receiver->isUnnamed()) {
            throw new InvalidArgumentException('El receptor nominado no puede ser innominado.');
        }
    }

    /**
     * Template name of the event group
     */
    public function getGroup(): string
    {
        return 'nomination';
    }

    /**
     * Data of the event group
     */
    protected function getData(): array
    {
        return [
            'cdc' => $this->cdc,
            'reason' => $this->reason,
            'receiver' => $this->receiver->toArray(),
        ];
    }
}
