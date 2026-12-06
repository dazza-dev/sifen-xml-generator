<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\DataLoader;

/**
 * A code and its description taken from one of the SIFEN catalogs in src/Data.
 */
class CatalogItem
{
    /**
     * Catalog entry
     */
    private array $data;

    /**
     * CatalogItem constructor
     *
     * @param  string  $catalog  Catalog filename without extension
     * @param  string|null  $name  Description that replaces the catalog one
     */
    public function __construct(string $catalog, int|string $code, ?string $name = null)
    {
        $this->data = (new DataLoader($catalog))->getByCode($code);

        if ($name !== null && $name !== '') {
            $this->data['name'] = $name;
        }
    }

    /**
     * Get code
     */
    public function getCode(): string
    {
        return (string) $this->data['code'];
    }

    /**
     * Get description
     */
    public function getName(): string
    {
        return $this->data['name'];
    }

    /**
     * Get another field of the catalog entry
     */
    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    /**
     * Get description cut to a maximum length
     */
    public function getShortName(int $length): string
    {
        return mb_substr($this->getName(), 0, $length);
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return $this->data;
    }
}
