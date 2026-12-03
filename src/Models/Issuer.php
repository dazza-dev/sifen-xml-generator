<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use InvalidArgumentException;

/**
 * Issuer of the DE (group D2, gEmis).
 */
class Issuer
{
    /**
     * Issuer name required by SIFEN in the test environment
     */
    public const TEST_NAME = 'DE generado en ambiente de prueba - sin valor comercial ni fiscal';

    public Ruc $ruc;

    public CatalogItem $taxpayerType;

    public ?CatalogItem $regimeType = null;

    public string $name;

    public ?string $tradeName = null;

    public string $address;

    public string $houseNumber;

    public ?string $addressComplement1 = null;

    public ?string $addressComplement2 = null;

    public Location $location;

    public string $phone;

    public string $email;

    public ?string $branchName = null;

    /**
     * Economic activities, 1 to 9
     *
     * @var array<int, array{code: string, description: string}>
     */
    public array $economicActivities = [];

    /**
     * Issuer constructor
     */
    public function __construct(array $data)
    {
        $this->ruc = new Ruc($data['ruc']);
        $this->taxpayerType = new CatalogItem('tipos-contribuyente', $data['taxpayer_type']);
        $this->name = $data['name'];
        $this->address = $data['address'];
        $this->houseNumber = (string) ($data['house_number'] ?? '0');
        $this->location = new Location($data['city']);
        $this->phone = $data['phone'];
        $this->email = $data['email'];
        $this->tradeName = $data['trade_name'] ?? null;
        $this->addressComplement1 = $data['address_complement_1'] ?? null;
        $this->addressComplement2 = $data['address_complement_2'] ?? null;
        $this->branchName = $data['branch_name'] ?? null;

        if (isset($data['regime_type'])) {
            $this->regimeType = new CatalogItem('tipos-regimen', $data['regime_type']);
        }

        $activities = $data['economic_activities'] ?? [];
        if (count($activities) < 1 || count($activities) > 9) {
            throw new InvalidArgumentException('El emisor debe tener entre 1 y 9 actividades económicas.');
        }

        foreach ($activities as $activity) {
            $this->economicActivities[] = [
                'code' => (string) $activity['code'],
                'description' => $activity['description'],
            ];
        }
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'ruc' => $this->ruc->toArray(),
            'taxpayer_type' => $this->taxpayerType->toArray(),
            'regime_type' => $this->regimeType?->toArray(),
            'name' => $this->name,
            'trade_name' => $this->tradeName,
            'address' => $this->address,
            'house_number' => $this->houseNumber,
            'address_complement_1' => $this->addressComplement1,
            'address_complement_2' => $this->addressComplement2,
            ...$this->location->toArray(),
            'phone' => $this->phone,
            'email' => $this->email,
            'branch_name' => $this->branchName,
            'economic_activities' => $this->economicActivities,
        ];
    }
}
