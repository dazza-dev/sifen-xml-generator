<?php

namespace DazzaDev\SifenXmlGenerator\Builders;

use DazzaDev\SifenXmlGenerator\Models\DebitNote;

class DebitNoteBuilder extends BaseDocumentBuilder
{
    /**
     * Create document instance
     */
    protected function createDocument(): DebitNote
    {
        return new DebitNote($this->environment, $this->documentData);
    }

    /**
     * Get additional required fields specific to the debit note
     */
    protected function getAdditionalRequiredFields(): array
    {
        return ['reason', 'associated_documents'];
    }

    /**
     * Get debit note
     */
    public function getDebitNote(): DebitNote
    {
        /** @var DebitNote */
        return $this->document;
    }
}
