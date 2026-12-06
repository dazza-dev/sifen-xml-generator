<?php

namespace DazzaDev\SifenXmlGenerator\Builders;

use DazzaDev\SifenXmlGenerator\Models\CreditNote;

class CreditNoteBuilder extends BaseDocumentBuilder
{
    /**
     * Create document instance
     */
    protected function createDocument(): CreditNote
    {
        return new CreditNote($this->environment, $this->documentData);
    }

    /**
     * Get additional required fields specific to the credit note
     */
    protected function getAdditionalRequiredFields(): array
    {
        return ['reason', 'associated_documents'];
    }

    /**
     * Get credit note
     */
    public function getCreditNote(): CreditNote
    {
        /** @var CreditNote */
        return $this->document;
    }
}
