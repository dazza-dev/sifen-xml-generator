<?php

namespace DazzaDev\SifenXmlGenerator\Models;

use DazzaDev\SifenXmlGenerator\Support\Cdc;
use InvalidArgumentException;

/**
 * Document referenced by the DE (group H, gCamDEAsoc): electronic, printed or electronic certificate.
 */
class AssociatedDocument
{
    /**
     * Associated document types
     */
    public const ELECTRONIC = 1;

    public const PRINTED = 2;

    public const CERTIFICATE = 3;

    /**
     * Certificate type that requires number and control code
     */
    public const MICROPRODUCER_CERTIFICATE = 2;

    public CatalogItem $type;

    public ?string $cdc = null;

    public ?array $printed = null;

    public ?array $certificate = null;

    public ?Ruc $fusedRuc = null;

    /**
     * AssociatedDocument constructor
     */
    public function __construct(array $data)
    {
        $this->type = new CatalogItem('tipos-documento-asociado', $data['type']);

        if (! empty($data['fused_ruc'])) {
            $this->fusedRuc = new Ruc($data['fused_ruc']);
        }

        match ((int) $this->type->getCode()) {
            self::ELECTRONIC => $this->setCdc($data),
            self::PRINTED => $this->setPrinted($data),
            self::CERTIFICATE => $this->setCertificate($data),
            default => throw new InvalidArgumentException("Tipo de documento asociado no soportado: {$this->type->getCode()}."),
        };
    }

    /**
     * Set the CDC of an electronic document
     */
    private function setCdc(array $data): void
    {
        $cdc = (string) ($data['cdc'] ?? '');

        if (! Cdc::isValid($cdc)) {
            throw new InvalidArgumentException("CDC del documento asociado inválido: '{$cdc}'.");
        }

        $this->cdc = $cdc;
    }

    /**
     * Set stamp, number and date of a printed document
     */
    private function setPrinted(array $data): void
    {
        foreach (['stamp_number', 'establishment', 'emission_point', 'number', 'document_type', 'date'] as $field) {
            if (! isset($data[$field])) {
                throw new InvalidArgumentException("Falta '{$field}' en el documento asociado impreso.");
            }
        }

        $documentType = new CatalogItem('tipos-documento-impreso', $data['document_type']);

        $this->printed = [
            'stamp_number' => str_pad((string) $data['stamp_number'], 8, '0', STR_PAD_LEFT),
            'establishment' => str_pad((string) $data['establishment'], 3, '0', STR_PAD_LEFT),
            'emission_point' => str_pad((string) $data['emission_point'], 3, '0', STR_PAD_LEFT),
            'number' => str_pad((string) $data['number'], 7, '0', STR_PAD_LEFT),
            'document_type' => $documentType->toArray(),
            'date' => $data['date'],
        ];
    }

    /**
     * Set type, number and control code of an electronic certificate
     */
    private function setCertificate(array $data): void
    {
        $type = new CatalogItem('tipos-constancia', $data['certificate_type'] ?? throw new InvalidArgumentException("Falta 'certificate_type' en la constancia asociada."));
        $isMicroproducer = (int) $type->getCode() === self::MICROPRODUCER_CERTIFICATE;

        if ($isMicroproducer && (empty($data['certificate_number']) || empty($data['control_code']))) {
            throw new InvalidArgumentException("La constancia de microproductores requiere 'certificate_number' y 'control_code'.");
        }

        $this->certificate = [
            'type' => $type->toArray(),
            'number' => $isMicroproducer ? (string) $data['certificate_number'] : null,
            'control_code' => $isMicroproducer ? (string) $data['control_code'] : null,
        ];
    }

    /**
     * Get the issuer RUC encoded in the associated CDC
     */
    public function getCdcRuc(): ?string
    {
        return $this->cdc === null ? null : ltrim(substr($this->cdc, 2, 8), '0');
    }

    /**
     * Get array representation
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->toArray(),
            'cdc' => $this->cdc,
            'printed' => $this->printed,
            'certificate' => $this->certificate,
            'fused_ruc' => $this->fusedRuc?->number,
        ];
    }
}
