<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

/**
 * Cancellation of an approved DTE by its issuer (rGeVeCan).
 */
class Cancellation extends Event
{
    public string $cdc;

    public string $reason;

    /**
     * Cancellation constructor
     */
    public function __construct(array $data)
    {
        parent::__construct($data);

        $this->cdc = $this->requireCdc($data);
        $this->reason = $this->require($data, 'reason');
    }

    /**
     * Template name of the event group
     */
    public function getGroup(): string
    {
        return 'cancellation';
    }

    /**
     * Data of the event group
     */
    protected function getData(): array
    {
        return [
            'cdc' => $this->cdc,
            'reason' => $this->reason,
        ];
    }
}
