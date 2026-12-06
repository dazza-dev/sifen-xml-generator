<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;

/**
 * Electronic credit note (NCE, iTiDE 5).
 */
class CreditNote extends Note
{
    /**
     * Document type code
     */
    public const TYPE = 5;

    /**
     * CreditNote constructor
     */
    public function __construct(Environments $environment, array $data)
    {
        parent::__construct($environment, self::TYPE, $data);
    }
}
