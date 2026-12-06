<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;

/**
 * Electronic debit note (NDE, iTiDE 6).
 */
class DebitNote extends Note
{
    /**
     * Document type code
     */
    public const TYPE = 6;

    /**
     * DebitNote constructor
     */
    public function __construct(Environments $environment, array $data)
    {
        parent::__construct($environment, self::TYPE, $data);
    }
}
