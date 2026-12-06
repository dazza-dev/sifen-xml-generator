<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Models\Concerns\HasOperationCondition;

/**
 * Electronic invoice (FE, iTiDE 1).
 */
class Invoice extends Document
{
    use HasOperationCondition;

    /**
     * Document type code
     */
    public const TYPE = 1;

    public CatalogItem $presenceIndicator;

    public ?Transport $transport = null;

    /**
     * Invoice constructor
     */
    public function __construct(Environments $environment, array $data)
    {
        parent::__construct($environment, self::TYPE, $data);

        $this->presenceIndicator = new CatalogItem('indicadores-presencia', $data['presence_indicator'] ?? 1, $data['presence_indicator_description'] ?? null);
        $this->setOperationCondition($data);

        if (isset($data['transport'])) {
            $this->transport = new Transport($data['transport']);
        }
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
            'operation_condition' => $this->operationConditionToArray(),
            ...($this->transport === null ? [] : ['transport' => $this->transport->toArray()]),
        ];
    }
}
