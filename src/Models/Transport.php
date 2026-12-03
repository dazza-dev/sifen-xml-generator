<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use InvalidArgumentException;

/**
 * Transport of the goods (group E10, gTransp): places, vehicles and carrier.
 */
class Transport
{
    /**
     * Air transport modality
     */
    public const AIR = 3;

    /**
     * Vehicle identified by its plate
     */
    public const PLATE_IDENTIFICATION = 2;

    /**
     * Carrier is a taxpayer
     */
    public const TAXPAYER_CARRIER = 1;

    public ?CatalogItem $type = null;

    public CatalogItem $modality;

    public CatalogItem $freightResponsible;

    public ?CatalogItem $negotiationCondition = null;

    public ?string $manifestNumber = null;

    public ?string $importDispatchNumber = null;

    public ?string $startDate = null;

    public ?string $endDate = null;

    public ?CatalogItem $destinationCountry = null;

    public ?Place $departure = null;

    /**
     * @var Place[]
     */
    public array $deliveries = [];

    /**
     * @var array<int, array>
     */
    public array $vehicles = [];

    public ?array $carrier = null;

    /**
     * Transport constructor
     */
    public function __construct(array $data)
    {
        $this->modality = new CatalogItem('modalidades-transporte', $data['modality']);
        $this->freightResponsible = new CatalogItem('responsables-flete', $data['freight_responsible']);
        $this->manifestNumber = $data['manifest_number'] ?? null;
        $this->importDispatchNumber = $data['import_dispatch_number'] ?? null;
        $this->startDate = $data['start_date'] ?? null;
        $this->endDate = $data['end_date'] ?? null;

        if (isset($data['type'])) {
            $this->type = new CatalogItem('tipos-transporte', $data['type']);
        }

        if (isset($data['negotiation_condition'])) {
            $this->negotiationCondition = new CatalogItem('condiciones-negociacion', $data['negotiation_condition']);
        }

        if (isset($data['destination_country'])) {
            $this->destinationCountry = new CatalogItem('paises', $data['destination_country']);
        }

        if ($this->startDate !== null && $this->endDate === null) {
            throw new InvalidArgumentException("Falta 'end_date' (fin del traslado) cuando se informa 'start_date'.");
        }

        if (isset($data['departure'])) {
            $this->departure = new Place($data['departure']);
        }

        if (count($data['deliveries'] ?? []) > 99) {
            throw new InvalidArgumentException('Se admiten hasta 99 locales de entrega.');
        }

        foreach ($data['deliveries'] ?? [] as $delivery) {
            $this->deliveries[] = new Place($delivery);
        }

        if (count($data['vehicles'] ?? []) > 4) {
            throw new InvalidArgumentException('Se admiten hasta 4 vehículos.');
        }

        foreach ($data['vehicles'] ?? [] as $vehicle) {
            $this->vehicles[] = $this->buildVehicle($vehicle);
        }

        if (isset($data['carrier'])) {
            $this->carrier = $this->buildCarrier($data['carrier']);
        }
    }

    /**
     * Build a vehicle (gVehTras)
     */
    private function buildVehicle(array $vehicle): array
    {
        $identification = new CatalogItem('tipos-identificacion-vehiculo', $vehicle['identification_type']);
        $byPlate = (int) $identification->getCode() === self::PLATE_IDENTIFICATION;
        $isAir = (int) $this->modality->getCode() === self::AIR;

        $plate = $vehicle['plate'] ?? null;
        if ($byPlate && ($plate === null || mb_strlen($plate) < 6 || mb_strlen($plate) > 7)) {
            throw new InvalidArgumentException('La matrícula del vehículo debe tener entre 6 y 7 caracteres (NT 005).');
        }

        if (! $byPlate && empty($vehicle['identification_number'])) {
            throw new InvalidArgumentException("Falta 'identification_number' del vehículo.");
        }

        if ($isAir && empty($vehicle['flight_number'])) {
            throw new InvalidArgumentException("Falta 'flight_number' en un transporte aéreo.");
        }

        return [
            'type' => $vehicle['type'],
            'brand' => $vehicle['brand'],
            'identification_type' => $identification->getCode(),
            'identification_number' => $byPlate ? null : $vehicle['identification_number'],
            'additional_data' => $vehicle['additional_data'] ?? null,
            'plate' => $byPlate ? $plate : null,
            'flight_number' => $isAir ? $vehicle['flight_number'] : null,
        ];
    }

    /**
     * Build the carrier (gCamTrans)
     */
    private function buildCarrier(array $carrier): array
    {
        $nature = (int) $carrier['nature'];
        $ruc = $nature === self::TAXPAYER_CARRIER ? new Ruc($carrier['ruc'] ?? '') : null;
        $documentType = $nature === self::TAXPAYER_CARRIER ? null : new CatalogItem('tipos-documento-identidad', $carrier['document_type'] ?? 0);
        $nationality = isset($carrier['nationality']) ? new CatalogItem('paises', $carrier['nationality']) : null;
        $agentRuc = isset($carrier['agent_ruc']) ? new Ruc($carrier['agent_ruc']) : null;

        return [
            'nature' => $nature,
            'name' => $carrier['name'],
            'ruc' => $ruc?->toArray(),
            'document_type' => $documentType?->toArray(),
            'document_number' => $documentType === null ? null : (string) $carrier['document_number'],
            'nationality' => $nationality?->toArray(),
            'driver_document_number' => (string) $carrier['driver_document_number'],
            'driver_name' => $carrier['driver_name'],
            'fiscal_address' => $carrier['fiscal_address'],
            'driver_address' => $carrier['driver_address'],
            'agent_name' => $carrier['agent_name'] ?? null,
            'agent_ruc' => $agentRuc?->toArray(),
            'agent_address' => $carrier['agent_address'] ?? null,
        ];
    }

    /**
     * Check if the carrier may be omitted: land transport with vehicles identified by number
     */
    public function carrierIsOptional(): bool
    {
        if ((int) $this->modality->getCode() !== 1) {
            return false;
        }

        foreach ($this->vehicles as $vehicle) {
            if ((int) $vehicle['identification_type'] !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type?->toArray(),
            'modality' => $this->modality->toArray(),
            'freight_responsible' => $this->freightResponsible->toArray(),
            'negotiation_condition' => $this->negotiationCondition?->toArray(),
            'manifest_number' => $this->manifestNumber,
            'import_dispatch_number' => $this->importDispatchNumber,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'destination_country' => $this->destinationCountry?->toArray(),
            'departure' => $this->departure?->toArray(),
            'deliveries' => array_map(fn (Place $place) => $place->toArray(), $this->deliveries),
            'vehicles' => $this->vehicles,
            'carrier' => $this->carrier,
        ];
    }
}
