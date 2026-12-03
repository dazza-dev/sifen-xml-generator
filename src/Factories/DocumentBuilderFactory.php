<?php

namespace DazzaDev\SifenXmlGenerator\Factories;

use DazzaDev\SifenXmlGenerator\Builders\BaseDocumentBuilder;
use DazzaDev\SifenXmlGenerator\Builders\InvoiceBuilder;
use DazzaDev\SifenXmlGenerator\Enums\Environments;
use InvalidArgumentException;

class DocumentBuilderFactory
{
    /**
     * Supported document types
     */
    public const INVOICE = 'invoice';

    /**
     * Create a document builder by document type
     */
    public static function create(Environments $environment, string $documentType, array $documentData): BaseDocumentBuilder
    {
        return match ($documentType) {
            self::INVOICE => self::createInvoice($environment, $documentData),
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
}
