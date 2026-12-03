<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

/**
 * Disconformity of the receiver with a DTE (rGeVeDisconf).
 */
class Disconformity extends Cancellation
{
    /**
     * Template name of the event group
     */
    public function getGroup(): string
    {
        return 'disconformity';
    }
}
