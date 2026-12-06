<?php

namespace DazzaDev\SifenXmlGenerator\Models;

/**
 * Departure or delivery place of the goods (groups E10.1 gCamSal and E10.2 gCamEnt).
 */
class Place
{
    public string $address;

    public string $houseNumber;

    public ?string $addressComplement1 = null;

    public ?string $addressComplement2 = null;

    public Location $location;

    public ?string $phone = null;

    /**
     * Place constructor
     */
    public function __construct(array $data)
    {
        $this->address = $data['address'];
        $this->houseNumber = (string) ($data['house_number'] ?? '0');
        $this->addressComplement1 = $data['address_complement_1'] ?? null;
        $this->addressComplement2 = $data['address_complement_2'] ?? null;
        $this->location = new Location($data['city']);
        $this->phone = $data['phone'] ?? null;
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'address' => $this->address,
            'house_number' => $this->houseNumber,
            'address_complement_1' => $this->addressComplement1,
            'address_complement_2' => $this->addressComplement2,
            'location' => $this->location->toArray(),
            'phone' => $this->phone,
        ];
    }
}
