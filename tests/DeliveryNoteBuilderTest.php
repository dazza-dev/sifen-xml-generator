<?php

namespace DazzaDev\SifenXmlGenerator\Tests;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Factories\DocumentBuilderFactory;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DeliveryNoteBuilderTest extends TestCase
{
    use DocumentFixtures;

    /**
     * Land transport by a third-party carrier
     */
    private function transportData(array $overrides = []): array
    {
        return [
            'type' => 2,
            'modality' => 1,
            'freight_responsible' => 1,
            'start_date' => '2026-12-03',
            'end_date' => '2026-12-04',
            'departure' => ['address' => 'Depósito central', 'house_number' => '100', 'city' => 1],
            'deliveries' => [
                ['address' => 'Sucursal San Lorenzo', 'house_number' => '250', 'city' => 1, 'phone' => '021555666'],
            ],
            'vehicles' => [
                ['type' => 'Camión', 'brand' => 'Mercedes', 'identification_type' => 2, 'plate' => 'ABC1234'],
            ],
            'carrier' => [
                'nature' => 1,
                'ruc' => '80000001-3',
                'name' => 'Transportes S.A.',
                'driver_document_number' => '1234567',
                'driver_name' => 'Juan Pérez',
                'fiscal_address' => 'Avda. Eusebio Ayala 1500',
                'driver_address' => 'Calle 1 entre 2 y 3',
            ],
            ...$overrides,
        ];
    }

    /**
     * Base delivery note data
     */
    private function deliveryNoteData(array $overrides = []): array
    {
        return $this->documentData([
            'number' => 3,
            'reason' => 1,
            'responsible' => 1,
            'km' => 25,
            'future_invoice_date' => '2026-12-10',
            'items' => [
                ['code' => 'P001', 'description' => 'Cajas de mercadería', 'quantity' => 10],
            ],
            'transport' => $this->transportData(),
            ...$overrides,
        ]);
    }

    public function test_delivery_note_is_valid_against_xsd(): void
    {
        $builder = DocumentBuilderFactory::create(Environments::TEST, DocumentBuilderFactory::DELIVERY_NOTE, $this->deliveryNoteData([
            'transaction_type' => 1,
        ]));
        $xml = $builder->getXml();

        $this->assertStringStartsWith('07', $builder->getCdc());
        $this->assertSame('7', $this->value($xml, '//s:iTiDE'));
        $this->assertSame('Traslado por ventas', $this->value($xml, '//s:gCamNRE/s:dDesMotEmiNR'));
        $this->assertSame('Emisor de la factura', $this->value($xml, '//s:dDesRespEmiNR'));
        $this->assertSame('25', $this->value($xml, '//s:dKmR'));
        $this->assertSame('2026-12-10', $this->value($xml, '//s:dFecEm'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gOpeCom)'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gValorItem)'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gCamIVA)'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gTotSub)'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gCamCond)'));
        $this->assertSame('Tercero', $this->value($xml, '//s:dDesTipTrans'));
        $this->assertSame('Depósito central', $this->value($xml, '//s:gCamSal/s:dDirLocSal'));
        $this->assertSame('021555666', $this->value($xml, '//s:gCamEnt/s:dTelEnt'));
        $this->assertSame('ABC1234', $this->value($xml, '//s:dNroMatVeh'));
        $this->assertSame('80000001', $this->value($xml, '//s:dRucTrans'));
    }

    public function test_air_transport_with_foreign_carrier_and_other_reason(): void
    {
        $xml = DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'reason' => 99,
            'reason_description' => 'Traslado para inventario anual',
            'freight_cost' => 50000,
            'associated_documents' => [
                ['type' => 1, 'cdc' => Cdc::build(1, '80069563', 1, '001', '001', '0000050', 2, '20261130', 1, '000000777')],
            ],
            'transport' => $this->transportData([
                'modality' => 3,
                'vehicles' => [
                    ['type' => 'Avión', 'brand' => 'Boeing', 'identification_type' => 1, 'identification_number' => 'ZP-123', 'flight_number' => 'PZ1234'],
                ],
                'carrier' => [
                    'nature' => 2,
                    'document_type' => 2,
                    'document_number' => 'AB123456',
                    'nationality' => 'ARG',
                    'name' => 'Carga Aérea SRL',
                    'driver_document_number' => 'X998877',
                    'driver_name' => 'Pedro Gómez',
                    'fiscal_address' => 'Buenos Aires 123',
                    'driver_address' => 'Buenos Aires 456',
                ],
            ]),
        ]))->getXml();

        $this->assertSame('Traslado para inventario anual', $this->value($xml, '//s:dDesMotEmiNR'));
        $this->assertSame('50000', $this->value($xml, '//s:cPreFle'));
        $this->assertSame('PZ1234', $this->value($xml, '//s:dNroVuelo'));
        $this->assertSame('ZP-123', $this->value($xml, '//s:dNroIDVeh'));
        $this->assertSame('Pasaporte', $this->value($xml, '//s:dDTipIDTrans'));
        $this->assertSame('ARG', $this->value($xml, '//s:cNacTrans'));
    }

    public function test_carrier_is_optional_for_land_vehicles_identified_by_number(): void
    {
        $xml = DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'transport' => $this->transportData([
                'vehicles' => [['type' => 'Camioneta', 'brand' => 'Toyota', 'identification_type' => 1, 'identification_number' => 'CH998877']],
                'carrier' => null,
            ]),
        ]))->getXml();

        $this->assertSame('0', $this->value($xml, 'count(//s:gCamTrans)'));
    }

    public function test_missing_carrier_is_rejected_for_vehicles_identified_by_plate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'transport' => $this->transportData(['carrier' => null]),
        ]));
    }

    public function test_missing_delivery_place_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'transport' => $this->transportData(['deliveries' => []]),
        ]));
    }

    public function test_import_without_dispatch_number_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData(['reason' => 5]));
    }

    public function test_sale_without_invoice_or_future_invoice_date_is_rejected(): void
    {
        $this->expectExceptionMessage('future_invoice_date');

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData(['future_invoice_date' => null]));
    }

    public function test_sale_with_associated_invoice_needs_no_future_invoice_date(): void
    {
        $xml = DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'future_invoice_date' => null,
            'associated_documents' => [
                ['type' => 1, 'cdc' => Cdc::build(1, '80069563', 1, '001', '001', '0000050', 2, '20261130', 1, '000000777')],
            ],
        ]))->getXml();

        $this->assertSame('0', $this->value($xml, 'count(//s:dFecEm)'));
    }

    public function test_future_invoice_date_after_emission_month_is_rejected(): void
    {
        $this->expectExceptionMessage('future_invoice_date');

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData(['future_invoice_date' => '2027-01-05']));
    }

    public function test_internal_transfer_to_another_ruc_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData(['reason' => 7]));
    }

    public function test_invalid_plate_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'transport' => $this->transportData([
                'vehicles' => [['type' => 'Camión', 'brand' => 'Volvo', 'identification_type' => 2, 'plate' => 'AB12']],
            ]),
        ]));
    }

    public function test_associated_credit_note_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'associated_documents' => [
                ['type' => 1, 'cdc' => Cdc::build(5, '80069563', 1, '001', '001', '0000010', 2, '20261101', 1, '000000555')],
            ],
        ]));
    }

    public function test_unnamed_receiver_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDeliveryNote(Environments::TEST, $this->deliveryNoteData([
            'receiver' => ['nature' => 2, 'operation_type' => 2, 'document_type' => 5],
        ]));
    }
}
