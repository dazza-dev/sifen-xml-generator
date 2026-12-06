<?php

namespace DazzaDev\SifenXmlGenerator\Builders;

use DazzaDev\SifenXmlGenerator\Exceptions\XmlException;
use DazzaDev\SifenXmlGenerator\Models\Events\Event;
use DazzaDev\SifenXmlGenerator\Validation\XsdValidator;
use DazzaDev\SifenXmlGenerator\XmlHelper;
use DOMDocument;

/**
 * Builds the gGroupGesEve XML of an event.
 */
class EventBuilder
{
    /**
     * EventBuilder constructor
     */
    public function __construct(protected Event $event) {}

    /**
     * Get event
     */
    public function getEvent(): Event
    {
        return $this->event;
    }

    /**
     * Get the unsigned gGroupGesEve XML, validated against the XSD
     */
    public function getXml(): DOMDocument
    {
        $xml = (new XmlHelper)->getXml('event', $this->event->toArray());
        $errors = XsdValidator::validateUnsignedEvent($xml);

        if ($errors !== []) {
            throw new XmlException('El XML del evento no cumple el XSD de SIFEN: '.$errors[0], $errors);
        }

        return $xml;
    }
}
