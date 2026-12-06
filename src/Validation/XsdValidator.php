<?php

namespace DazzaDev\SifenXmlGenerator\Validation;

use DOMDocument;
use DOMElement;

/**
 * Validates DE XML against the official v150 schemas shipped in src/Schemas.
 */
class XsdValidator
{
    /**
     * SIFEN namespace
     */
    public const NAMESPACE = 'http://ekuatia.set.gov.py/sifen/xsd';

    /**
     * Validate a signed rDE (with Signature and gCamFuFD).
     *
     * @return string[] Validation errors, empty when the XML is valid
     */
    public static function validateSigned(DOMDocument $xml): array
    {
        return self::validate($xml, 'siRecepDE_v150.xsd');
    }

    /**
     * Validate only the DE node of an rDE that is not signed yet.
     *
     * @return string[] Validation errors, empty when the XML is valid
     */
    public static function validateUnsigned(DOMDocument $xml): array
    {
        return self::validateNode($xml, 'DE', 'DE_Unsigned_v150.xsd');
    }

    /**
     * Validate only the rEve node of an event that is not signed yet.
     *
     * @return string[] Validation errors, empty when the XML is valid
     */
    public static function validateUnsignedEvent(DOMDocument $xml): array
    {
        return self::validateNode($xml, 'rEve', 'Evento_Unsigned_v150.xsd');
    }

    /**
     * Validate the first node with the given name against a schema file.
     *
     * @return string[]
     */
    private static function validateNode(DOMDocument $xml, string $name, string $schema): array
    {
        $node = $xml->getElementsByTagNameNS(self::NAMESPACE, $name)->item(0);

        if (! $node instanceof DOMElement) {
            return ["El XML no contiene el nodo {$name}."];
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->appendChild($document->importNode($node, true));

        return self::validate($document, $schema);
    }

    /**
     * Validate an XML document against a schema file.
     *
     * @return string[]
     */
    private static function validate(DOMDocument $xml, string $schema): array
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $xml->schemaValidate(dirname(__DIR__).'/Schemas/'.$schema);

        $errors = array_map(
            fn ($error) => sprintf('Línea %d: %s', $error->line, trim($error->message)),
            libxml_get_errors()
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $errors;
    }
}
