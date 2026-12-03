<?php

namespace DazzaDev\SifenXmlGenerator\Models;

/**
 * Department, district and city resolved from a city code of the DNIT geographic table.
 */
class Location
{
    /**
     * Maximum length of district and city descriptions in the XSD
     */
    private const NAME_LENGTH = 30;

    public CatalogItem $department;

    public CatalogItem $district;

    public CatalogItem $city;

    /**
     * Location constructor
     */
    public function __construct(int|string $cityCode)
    {
        $this->city = new CatalogItem('ciudades', $cityCode);
        $this->district = new CatalogItem('distritos', $this->city->get('district'));
        $this->department = new CatalogItem('departamentos', $this->city->get('department'));
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'department' => [
                'code' => $this->department->getCode(),
                'name' => $this->department->getName(),
            ],
            'district' => [
                'code' => $this->district->getCode(),
                'name' => $this->district->getShortName(self::NAME_LENGTH),
            ],
            'city' => [
                'code' => $this->city->getCode(),
                'name' => $this->city->getShortName(self::NAME_LENGTH),
            ],
        ];
    }
}
