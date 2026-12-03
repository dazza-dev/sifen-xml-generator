<?php

namespace DazzaDev\SifenXmlGenerator\Models\Events;

use DazzaDev\SifenXmlGenerator\Models\CatalogItem;
use DazzaDev\SifenXmlGenerator\Models\Location;
use DazzaDev\SifenXmlGenerator\Models\Ruc;
use InvalidArgumentException;

/**
 * Update of the transport data of a DTE: delivery place, driver, carrier or vehicle (rGeVeTr).
 */
class TransportUpdate extends Event
{
    /**
     * Reasons of the event
     */
    public const DELIVERY = 1;

    public const DRIVER = 2;

    public const CARRIER = 3;

    public const VEHICLE = 4;

    public string $cdc;

    public CatalogItem $reason;

    public ?array $delivery = null;

    public ?array $driver = null;

    public ?array $carrier = null;

    public ?array $vehicle = null;

    /**
     * TransportUpdate constructor
     */
    public function __construct(array $data)
    {
        parent::__construct($data);

        $this->cdc = $this->requireCdc($data);
        $this->reason = new CatalogItem('motivos-evento-transporte', $this->require($data, 'reason'));

        match ((int) $this->reason->getCode()) {
            self::DELIVERY => $this->delivery = $this->buildDelivery($this->require($data, 'delivery')),
            self::DRIVER => $this->driver = $this->buildDriver($this->require($data, 'driver')),
            self::CARRIER => $this->carrier = $this->buildCarrier($this->require($data, 'carrier')),
            self::VEHICLE => $this->vehicle = $this->buildVehicle($this->require($data, 'vehicle')),
            default => throw new InvalidArgumentException("Motivo de actualización de transporte no soportado: {$this->reason->getCode()}."),
        };
    }

    /**
     * Build the new delivery place
     */
    private function buildDelivery(array $delivery): array
    {
        return [
            'address' => $this->require($delivery, 'address'),
            'house_number' => (string) ($delivery['house_number'] ?? '0'),
            'address_complement_1' => $delivery['address_complement_1'] ?? null,
            'location' => (new Location($this->require($delivery, 'city')))->toArray(),
        ];
    }

    /**
     * Build the new driver
     */
    private function buildDriver(array $driver): array
    {
        return [
            'name' => $this->require($driver, 'name'),
            'document_number' => (string) $this->require($driver, 'document_number'),
        ];
    }

    /**
     * Build the new carrier
     */
    private function buildCarrier(array $carrier): array
    {
        $nature = (int) $this->require($carrier, 'nature');
        $isTaxpayer = $nature === EventReceiver::TAXPAYER;
        $documentType = $isTaxpayer ? null : new CatalogItem('tipos-documento-identidad', $this->require($carrier, 'document_type'));

        return [
            'nature' => $nature,
            'name' => $this->require($carrier, 'name'),
            'ruc' => $isTaxpayer ? (new Ruc($this->require($carrier, 'ruc')))->toArray() : null,
            'document_type' => $documentType?->toArray(),
            'document_number' => $isTaxpayer ? null : (string) $this->require($carrier, 'document_number'),
        ];
    }

    /**
     * Build the new vehicle
     */
    private function buildVehicle(array $vehicle): array
    {
        $identification = (int) (new CatalogItem('tipos-identificacion-vehiculo', $this->require($vehicle, 'identification_type')))->getCode();

        return [
            'transport_type' => (new CatalogItem('tipos-transporte', $this->require($vehicle, 'transport_type')))->toArray(),
            'modality' => (new CatalogItem('modalidades-transporte', $this->require($vehicle, 'modality')))->toArray(),
            'type' => $this->require($vehicle, 'type'),
            'brand' => $this->require($vehicle, 'brand'),
            'identification_type' => $identification,
            'identification_number' => $identification === 1 ? $this->require($vehicle, 'identification_number') : null,
            'plate' => $identification === 2 ? $this->require($vehicle, 'plate') : null,
        ];
    }

    /**
     * Template name of the event group
     */
    public function getGroup(): string
    {
        return 'transport-update';
    }

    /**
     * Data of the event group
     */
    protected function getData(): array
    {
        return [
            'cdc' => $this->cdc,
            'reason' => $this->reason->getCode(),
            'delivery' => $this->delivery,
            'driver' => $this->driver,
            'carrier' => $this->carrier,
            'vehicle' => $this->vehicle,
        ];
    }
}
