<?php

namespace DazzaDev\SifenXmlGenerator\Builders;

use DazzaDev\SifenXmlGenerator\Models\Invoice;

class InvoiceBuilder extends BaseDocumentBuilder
{
    /**
     * Create document instance
     */
    protected function createDocument(): Invoice
    {
        return new Invoice($this->environment, $this->documentData);
    }

    /**
     * Get additional required fields specific to the invoice
     */
    protected function getAdditionalRequiredFields(): array
    {
        return ['transaction_type'];
    }

    /**
     * Get invoice
     */
    public function getInvoice(): Invoice
    {
        /** @var Invoice */
        return $this->document;
    }
}
