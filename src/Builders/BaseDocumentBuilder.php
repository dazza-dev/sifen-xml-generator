<?php

namespace DazzaDev\SifenXmlGenerator\Builders;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Exceptions\XmlException;
use DazzaDev\SifenXmlGenerator\Models\Document;
use DazzaDev\SifenXmlGenerator\Validation\XsdValidator;
use DazzaDev\SifenXmlGenerator\XmlHelper;
use DOMDocument;
use InvalidArgumentException;

abstract class BaseDocumentBuilder
{
    protected Environments $environment;

    protected array $documentData;

    protected Document $document;

    /**
     * BaseDocumentBuilder constructor
     */
    public function __construct(Environments $environment, array $documentData)
    {
        $this->environment = $environment;
        $this->documentData = $documentData;

        $this->validateRequiredData();

        $this->document = $this->createDocument();
    }

    /**
     * Create document instance
     */
    abstract protected function createDocument(): Document;

    /**
     * Get additional required fields specific to document type
     */
    protected function getAdditionalRequiredFields(): array
    {
        return [];
    }

    /**
     * Get document
     */
    public function getDocument(): Document
    {
        return $this->document;
    }

    /**
     * Get CDC (44 characters)
     */
    public function getCdc(): string
    {
        return $this->document->cdc;
    }

    /**
     * Get document number (001-001-0000001)
     */
    public function getDocumentNumber(): string
    {
        return $this->document->getDocumentNumber();
    }

    /**
     * Get the unsigned rDE XML, validated against the XSD
     */
    public function getXml(): DOMDocument
    {
        $xml = (new XmlHelper)->getXml('rde', $this->document->toArray());

        $errors = XsdValidator::validateUnsigned($xml);
        if ($errors !== []) {
            throw new XmlException('El XML generado no cumple el XSD de SIFEN: '.$errors[0], $errors);
        }

        return $xml;
    }

    /**
     * Validate required data
     */
    protected function validateRequiredData(): void
    {
        $requiredFields = array_merge(
            ['date', 'number', 'stamp', 'issuer', 'receiver', 'items'],
            $this->getAdditionalRequiredFields()
        );

        foreach ($requiredFields as $field) {
            if (! isset($this->documentData[$field])) {
                throw new InvalidArgumentException("Falta el campo requerido: {$field}");
            }
        }
    }
}
