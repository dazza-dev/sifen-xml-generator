<?php

namespace DazzaDev\SifenXmlGenerator;

use DazzaDev\SifenXmlGenerator\Exceptions\XmlException;
use DOMDocument;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class XmlHelper
{
    /**
     * Render a Twig view into a DOMDocument without whitespace between tags
     */
    public function getXml(string $view, array $data): DOMDocument
    {
        $loader = new FilesystemLoader(__DIR__.'/Views');
        $twig = new Environment($loader, ['strict_variables' => false]);
        $xml = $twig->render($view.'.xml.twig', $data);

        return $this->convertToDOMDocument($xml);
    }

    /**
     * Convert XML string to DOMDocument
     */
    public function convertToDOMDocument(string $xml): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = false;
        $document->formatOutput = false;
        $loaded = $document->loadXML($xml, LIBXML_NONET);

        $errors = array_map(fn ($error) => trim($error->message), libxml_get_errors());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw new XmlException('Error al convertir el XML a DOMDocument.', $errors);
        }

        return $document;
    }
}
