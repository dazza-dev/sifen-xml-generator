<?php

namespace DazzaDev\SifenXmlGenerator\Builders;

use DazzaDev\SifenXmlGenerator\Models\DeliveryNote;

class DeliveryNoteBuilder extends BaseDocumentBuilder
{
    /**
     * Create document instance
     */
    protected function createDocument(): DeliveryNote
    {
        return new DeliveryNote($this->environment, $this->documentData);
    }

    /**
     * Get additional required fields specific to document type
     */
    protected function getAdditionalRequiredFields(): array
    {
        return ['reason', 'responsible', 'km', 'transport'];
    }
}
