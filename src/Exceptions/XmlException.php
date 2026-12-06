<?php

namespace DazzaDev\SifenXmlGenerator\Exceptions;

use Exception;

/**
 * Thrown when the generated XML cannot be built or does not match the SIFEN schema.
 */
class XmlException extends Exception
{
    /**
     * Schema validation errors
     *
     * @var string[]
     */
    private array $errors;

    /**
     * XmlException constructor
     *
     * @param  string[]  $errors
     */
    public function __construct(string $message, array $errors = [])
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    /**
     * Get schema validation errors
     *
     * @return string[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
