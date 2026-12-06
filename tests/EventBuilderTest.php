<?php

namespace DazzaDev\SifenXmlGenerator\Tests;

use DazzaDev\SifenXmlGenerator\Factories\EventBuilderFactory;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use DOMDocument;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EventBuilderTest extends TestCase
{
    use DocumentFixtures;

    /**
     * CDC of a document issued by the fixture issuer
     */
    private function cdc(int $documentType = 1): string
    {
        return Cdc::build($documentType, '80069563', 1, '001', '001', '0000050', 2, '20261130', 1, '000000777');
    }

    /**
     * Build the XML of an event, with a fixed id and signature date
     */
    private function xml(string $type, array $data): DOMDocument
    {
        return EventBuilderFactory::create($type, ['id' => 1, 'signature_date' => '2026-12-02 10:00:00', ...$data])->getXml();
    }

    public function test_cancellation_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::CANCELLATION, ['cdc' => $this->cdc(), 'reason' => 'Error en el precio']);

        $this->assertSame('1', $this->value($xml, '//s:rEve/@Id'));
        $this->assertSame('2026-12-02T10:00:00', $this->value($xml, '//s:rEve/s:dFecFirma'));
        $this->assertSame($this->cdc(), $this->value($xml, '//s:rGeVeCan/s:Id'));
        $this->assertSame('Error en el precio', $this->value($xml, '//s:rGeVeCan/s:mOtEve'));
    }

    public function test_event_group_keeps_the_schema_instance_namespace_in_use(): void
    {
        $xml = $this->xml(EventBuilderFactory::CANCELLATION, ['cdc' => $this->cdc(), 'reason' => 'Error en el precio']);
        $schemaLocation = 'http://ekuatia.set.gov.py/sifen/xsd siRecepEvento_v150.xsd';

        $this->assertSame($schemaLocation, $this->value($xml, '/s:gGroupGesEve/@xsi:schemaLocation'));
        $this->assertSame($schemaLocation, $this->value($xml, '//s:rGesEve/@xsi:schemaLocation'));
    }

    public function test_disablement_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::DISABLEMENT, [
            'stamp_number' => '12345678',
            'establishment' => 1,
            'emission_point' => 2,
            'start_number' => 10,
            'end_number' => 20,
            'document_type' => 1,
            'reason' => 'Salto de numeración',
        ]);

        $this->assertSame('001', $this->value($xml, '//s:dEst'));
        $this->assertSame('002', $this->value($xml, '//s:dPunExp'));
        $this->assertSame('0000010', $this->value($xml, '//s:dNumIn'));
        $this->assertSame('0000020', $this->value($xml, '//s:dNumFin'));
        $this->assertSame('1', $this->value($xml, '//s:rGeVeInu/s:iTiDE'));
    }

    public function test_disablement_over_1000_numbers_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->xml(EventBuilderFactory::DISABLEMENT, [
            'stamp_number' => '12345678',
            'establishment' => 1,
            'emission_point' => 1,
            'start_number' => 1,
            'end_number' => 1001,
            'document_type' => 1,
            'reason' => 'Salto de numeración',
        ]);
    }

    public function test_receipt_notification_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::RECEIPT_NOTIFICATION, [
            'cdc' => $this->cdc(),
            'emission_date' => '2026-11-30 09:00:00',
            'receipt_date' => '2026-12-01 15:30:00',
            'receiver' => ['type' => 1, 'name' => 'Cliente S.A.', 'ruc' => '80000001-3'],
            'total_gs' => 300000,
        ]);

        $this->assertSame('80000001', $this->value($xml, '//s:rGeVeNotRec/s:dRucRec'));
        $this->assertSame('3', $this->value($xml, '//s:rGeVeNotRec/s:dDVRec'));
        $this->assertSame('300000', $this->value($xml, '//s:dTotalGs'));
    }

    public function test_partial_conformity_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::CONFORMITY, [
            'cdc' => $this->cdc(),
            'type' => 2,
            'receipt_date' => '2026-12-15 08:00:00',
        ]);

        $this->assertSame('2', $this->value($xml, '//s:iTipConf'));
        $this->assertSame('2026-12-15T08:00:00', $this->value($xml, '//s:rGeVeConf/s:dFecRecep'));
    }

    public function test_partial_conformity_without_receipt_date_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->xml(EventBuilderFactory::CONFORMITY, ['cdc' => $this->cdc(), 'type' => 2]);
    }

    public function test_disconformity_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::DISCONFORMITY, ['cdc' => $this->cdc(), 'reason' => 'Mercadería dañada']);

        $this->assertSame('Mercadería dañada', $this->value($xml, '//s:rGeVeDisconf/s:mOtEve'));
    }

    public function test_unawareness_by_non_taxpayer_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::UNAWARENESS, [
            'cdc' => $this->cdc(),
            'emission_date' => '2026-11-30 09:00:00',
            'receipt_date' => '2026-12-01 15:30:00',
            'receiver' => ['type' => 2, 'name' => 'Juan Pérez', 'document_type' => 1, 'document_number' => '1234567'],
            'reason' => 'No realicé esta compra',
        ]);

        $this->assertSame('1', $this->value($xml, '//s:rGeVeDescon/s:dTipIDRec'));
        $this->assertSame('1234567', $this->value($xml, '//s:rGeVeDescon/s:dNumID'));
        $this->assertSame('0', $this->value($xml, 'count(//s:rGeVeDescon/s:dRucRec)'));
    }

    public function test_nomination_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::NOMINATION, [
            'cdc' => $this->cdc(),
            'reason' => 'Nominación del receptor',
            'receiver' => [
                'nature' => 1,
                'operation_type' => 1,
                'taxpayer_type' => 2,
                'ruc' => '80000001-3',
                'name' => 'Cliente S.A.',
                'address' => 'Avda. España',
                'house_number' => '123',
                'city' => 1,
            ],
        ]);

        $this->assertSame('80000001', $this->value($xml, '//s:rGEveNom/s:dRucRec'));
        $this->assertSame('Avda. España', $this->value($xml, '//s:rGEveNom/s:dDirRec'));
    }

    public function test_nomination_of_a_credit_note_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->xml(EventBuilderFactory::NOMINATION, [
            'cdc' => $this->cdc(5),
            'reason' => 'Nominación del receptor',
            'receiver' => ['nature' => 1, 'operation_type' => 1, 'taxpayer_type' => 2, 'ruc' => '80000001-3', 'name' => 'Cliente S.A.'],
        ]);
    }

    public function test_transport_update_of_delivery_place_is_valid_against_xsd(): void
    {
        $xml = $this->xml(EventBuilderFactory::TRANSPORT_UPDATE, [
            'cdc' => $this->cdc(7),
            'reason' => 1,
            'delivery' => ['address' => 'Nueva sucursal', 'house_number' => '50', 'city' => 1],
        ]);

        $this->assertSame('1', $this->value($xml, '//s:dMotEv'));
        $this->assertSame('Nueva sucursal', $this->value($xml, '//s:dDirEnt'));
        $this->assertSame('1', $this->value($xml, '//s:rGeVeTr/s:cCiuEnt'));
    }

    public function test_transport_update_of_carrier_and_vehicle_is_valid_against_xsd(): void
    {
        $carrier = $this->xml(EventBuilderFactory::TRANSPORT_UPDATE, [
            'cdc' => $this->cdc(7),
            'reason' => 3,
            'carrier' => ['nature' => 2, 'name' => 'Pedro Gómez', 'document_type' => 1, 'document_number' => '7654321'],
        ]);
        $vehicle = $this->xml(EventBuilderFactory::TRANSPORT_UPDATE, [
            'cdc' => $this->cdc(7),
            'reason' => 4,
            'vehicle' => ['transport_type' => 1, 'modality' => 1, 'type' => 'Camión', 'brand' => 'Scania', 'identification_type' => 2, 'plate' => 'ABC123'],
        ]);

        $this->assertSame('Cédula paraguaya', $this->value($carrier, '//s:dDTipIDTrans'));
        $this->assertSame('ABC123', $this->value($vehicle, '//s:dNroMatVeh'));
        $this->assertSame('Terrestre', $this->value($vehicle, '//s:dDesModTrans'));
    }

    public function test_invalid_cdc_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->xml(EventBuilderFactory::CANCELLATION, ['cdc' => substr($this->cdc(), 0, 43).'0', 'reason' => 'Error en el precio']);
    }

    public function test_missing_id_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        EventBuilderFactory::create(EventBuilderFactory::CANCELLATION, ['cdc' => $this->cdc(), 'reason' => 'Error en el precio']);
    }
}
