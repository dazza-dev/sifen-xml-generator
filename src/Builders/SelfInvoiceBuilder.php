<?php

namespace DazzaDev\SifenXmlGenerator\Builders;

use DazzaDev\SifenXmlGenerator\Models\SelfInvoice;

class SelfInvoiceBuilder extends BaseDocumentBuilder
{
    /**
     * Create document instance
     */
    protected function createDocument(): SelfInvoice
    {
        return new SelfInvoice($this->environment, $this->documentData);
    }

    /**
     * Self-invoices take the receiver from the issuer
     */
    protected function validateRequiredData(): void
    {
        $this->documentData['receiver'] ??= [];

        parent::validateRequiredData();
    }

    /**
     * Get additional required fields specific to the self-invoice
     */
    protected function getAdditionalRequiredFields(): array
    {
        return ['transaction_type', 'seller', 'associated_documents'];
    }

    /**
     * Get self-invoice
     */
    public function getSelfInvoice(): SelfInvoice
    {
        /** @var SelfInvoice */
        return $this->document;
    }
}
