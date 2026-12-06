<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use InvalidArgumentException;

/**
 * Receiver of the DE (group D3, gDatRec).
 */
class Receiver
{
    /**
     * Receiver is a taxpayer with RUC
     */
    public const TAXPAYER = 1;

    /**
     * Operation with a final consumer (B2C)
     */
    public const CONSUMER_OPERATION = 2;

    /**
     * Operation with a foreign receiver (B2F)
     */
    public const FOREIGN_OPERATION = 4;

    /**
     * Document type of an unnamed receiver
     */
    public const UNNAMED_DOCUMENT = '5';

    public CatalogItem $nature;

    public CatalogItem $operationType;

    public CatalogItem $country;

    public ?CatalogItem $taxpayerType = null;

    public ?Ruc $ruc = null;

    public ?CatalogItem $documentType = null;

    public ?string $documentNumber = null;

    public string $name;

    public ?string $tradeName = null;

    public ?string $address = null;

    public ?string $houseNumber = null;

    public ?Location $location = null;

    public ?string $phone = null;

    public ?string $mobile = null;

    public ?string $email = null;

    public ?string $customerCode = null;

    /**
     * Receiver constructor
     */
    public function __construct(array $data)
    {
        $this->nature = new CatalogItem('naturalezas-receptor', $data['nature']);
        $this->operationType = new CatalogItem('tipos-operacion', $data['operation_type']);
        $this->country = new CatalogItem('paises', $data['country'] ?? 'PRY');
        $this->name = $data['name'] ?? '';
        $this->tradeName = $data['trade_name'] ?? null;
        $this->phone = $data['phone'] ?? null;
        $this->mobile = $data['mobile'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->customerCode = isset($data['customer_code']) ? (string) $data['customer_code'] : null;

        if ($this->isTaxpayer()) {
            $this->taxpayerType = new CatalogItem('tipos-contribuyente', $data['taxpayer_type']);
            $this->ruc = new Ruc($data['ruc']);
        } elseif (! $this->isForeign()) {
            $this->documentType = new CatalogItem('tipos-documento-identidad-receptor', $data['document_type'], $data['document_type_description'] ?? null);
            $this->documentNumber = (string) ($data['document_number'] ?? '');
        }

        if ($this->isUnnamed()) {
            if ((int) $this->operationType->getCode() !== self::CONSUMER_OPERATION) {
                throw new InvalidArgumentException('El receptor innominado solo se admite en operaciones B2C.');
            }

            $this->name = 'Sin Nombre';
            $this->documentNumber = '0';
        }

        if ($this->name === '') {
            throw new InvalidArgumentException('Falta el nombre del receptor.');
        }

        if (! empty($data['address'])) {
            $this->address = $data['address'];
            $this->houseNumber = (string) ($data['house_number'] ?? '0');

            if (! $this->isForeign() && isset($data['city'])) {
                $this->location = new Location($data['city']);
            }
        }
    }

    /**
     * Check if the receiver is a taxpayer
     */
    public function isTaxpayer(): bool
    {
        return (int) $this->nature->getCode() === self::TAXPAYER;
    }

    /**
     * Check if the operation is with a foreign receiver
     */
    public function isForeign(): bool
    {
        return (int) $this->operationType->getCode() === self::FOREIGN_OPERATION;
    }

    /**
     * Check if the receiver is unnamed (innominado)
     */
    public function isUnnamed(): bool
    {
        return $this->documentType?->getCode() === self::UNNAMED_DOCUMENT;
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'nature' => $this->nature->toArray(),
            'operation_type' => $this->operationType->toArray(),
            'country' => $this->country->toArray(),
            'taxpayer_type' => $this->taxpayerType?->toArray(),
            'ruc' => $this->ruc?->toArray(),
            'document_type' => $this->documentType?->toArray(),
            'document_number' => $this->documentNumber,
            'name' => $this->name,
            'trade_name' => $this->tradeName,
            'address' => $this->address,
            'house_number' => $this->houseNumber,
            'location' => $this->location?->toArray(),
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'customer_code' => $this->customerCode,
        ];
    }
}
