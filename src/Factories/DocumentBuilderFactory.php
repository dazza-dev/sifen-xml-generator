<?php

namespace DazzaDev\SifenXmlGenerator\Factories;

use DazzaDev\SifenXmlGenerator\Builders\BaseDocumentBuilder;
use DazzaDev\SifenXmlGenerator\Builders\CreditNoteBuilder;
use DazzaDev\SifenXmlGenerator\Builders\DebitNoteBuilder;
use DazzaDev\SifenXmlGenerator\Builders\DeliveryNoteBuilder;
use DazzaDev\SifenXmlGenerator\Builders\InvoiceBuilder;
use DazzaDev\SifenXmlGenerator\Builders\SelfInvoiceBuilder;
use DazzaDev\SifenXmlGenerator\Enums\Environments;
use InvalidArgumentException;

class DocumentBuilderFactory
{
    /**
     * Supported document types
     */
    public const INVOICE = 'invoice';

    public const SELF_INVOICE = 'self-invoice';

    public const CREDIT_NOTE = 'credit-note';

    public const DEBIT_NOTE = 'debit-note';

    public const DELIVERY_NOTE = 'delivery-note';

    /**
     * Create a document builder by document type
     */
    public static function create(Environments $environment, string $documentType, array $documentData): BaseDocumentBuilder
    {
        return match ($documentType) {
            self::INVOICE => self::createInvoice($environment, $documentData),
            self::SELF_INVOICE => self::createSelfInvoice($environment, $documentData),
            self::CREDIT_NOTE => self::createCreditNote($environment, $documentData),
            self::DEBIT_NOTE => self::createDebitNote($environment, $documentData),
            self::DELIVERY_NOTE => self::createDeliveryNote($environment, $documentData),
            default => throw new InvalidArgumentException("Unsupported document type: {$documentType}"),
        };
    }

    /**
     * Create an invoice builder
     */
    public static function createInvoice(Environments $environment, array $documentData): InvoiceBuilder
    {
        return new InvoiceBuilder($environment, $documentData);
    }

    /**
     * Create a self-invoice builder
     */
    public static function createSelfInvoice(Environments $environment, array $documentData): SelfInvoiceBuilder
    {
        return new SelfInvoiceBuilder($environment, $documentData);
    }

    /**
     * Create a credit note builder
     */
    public static function createCreditNote(Environments $environment, array $documentData): CreditNoteBuilder
    {
        return new CreditNoteBuilder($environment, $documentData);
    }

    /**
     * Create a debit note builder
     */
    public static function createDebitNote(Environments $environment, array $documentData): DebitNoteBuilder
    {
        return new DebitNoteBuilder($environment, $documentData);
    }

    /**
     * Create a delivery note builder
     */
    public static function createDeliveryNote(Environments $environment, array $documentData): DeliveryNoteBuilder
    {
        return new DeliveryNoteBuilder($environment, $documentData);
    }
}
