<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

use DazzaDev\SifenXmlGenerator\Support\Cdc;
use DazzaDev\SifenXmlGenerator\Support\Date;
use InvalidArgumentException;

/**
 * Common data of every event (group GDE, rEve).
 */
abstract class Event
{
    public int $id;

    public string $signatureDate;

    /**
     * Event constructor
     */
    public function __construct(array $data)
    {
        $id = $data['id'] ?? throw new InvalidArgumentException("Falta 'id' (identificador del evento).");

        if (! ctype_digit((string) $id) || (int) $id < 1 || strlen((string) $id) > 10) {
            throw new InvalidArgumentException("'id' del evento debe ser un número de 1 a 10 dígitos.");
        }

        $this->id = (int) $id;
        $this->signatureDate = Date::format($data['signature_date'] ?? 'now');
    }

    /**
     * Template name of the event group in Views/Events
     */
    abstract public function getGroup(): string;

    /**
     * Data of the event group
     */
    abstract protected function getData(): array;

    /**
     * Get a required and valid CDC from the event data
     */
    protected function requireCdc(array $data): string
    {
        $cdc = (string) ($data['cdc'] ?? throw new InvalidArgumentException("Falta 'cdc' en el evento."));

        if (! Cdc::isValid($cdc)) {
            throw new InvalidArgumentException("El CDC {$cdc} no es válido.");
        }

        return $cdc;
    }

    /**
     * Get a required field from the event data
     */
    protected function require(array $data, string $field): mixed
    {
        return $data[$field] ?? throw new InvalidArgumentException("Falta '{$field}' en el evento.");
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'signature_date' => $this->signatureDate,
            'group' => $this->getGroup(),
            'event' => $this->getData(),
        ];
    }
}
