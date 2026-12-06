<?php

namespace DazzaDev\SifenXmlGenerator\Models;

/**
 * Seller of a self-invoice and place of the transaction (group E4, gCamAE).
 */
class Seller
{
    public CatalogItem $nature;

    public CatalogItem $documentType;

    public string $documentNumber;

    public string $name;

    public string $address;

    public string $houseNumber;

    public Location $location;

    public string $transactionAddress;

    public Location $transactionLocation;

    /**
     * Seller constructor
     */
    public function __construct(array $data)
    {
        $this->nature = new CatalogItem('naturalezas-vendedor', $data['nature']);
        $this->documentType = new CatalogItem('tipos-documento-identidad', $data['document_type']);
        $this->documentNumber = (string) $data['document_number'];
        $this->name = $data['name'];
        $this->address = $data['address'];
        $this->houseNumber = (string) ($data['house_number'] ?? '0');
        $this->location = new Location($data['city']);
        $this->transactionAddress = $data['transaction_address'] ?? $data['address'];
        $this->transactionLocation = new Location($data['transaction_city'] ?? $data['city']);
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'nature' => $this->nature->toArray(),
            'document_type' => $this->documentType->toArray(),
            'document_number' => $this->documentNumber,
            'name' => $this->name,
            'address' => $this->address,
            'house_number' => $this->houseNumber,
            'location' => $this->location->toArray(),
            'transaction_address' => $this->transactionAddress,
            'transaction_location' => $this->transactionLocation->toArray(),
        ];
    }
}
