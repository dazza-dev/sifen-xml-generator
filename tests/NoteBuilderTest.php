<?php

namespace DazzaDev\SifenXmlGenerator\Tests;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Factories\DocumentBuilderFactory;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class NoteBuilderTest extends TestCase
{
    use DocumentFixtures;

    /**
     * CDC of an invoice issued by the fixture issuer
     */
    private function invoiceCdc(): string
    {
        return Cdc::build(1, '80069563', 1, '001', '001', '0000050', 2, '20261130', 1, '000000777');
    }

    /**
     * Base note data referencing an electronic invoice
     */
    private function noteData(array $overrides = []): array
    {
        return $this->documentData([
            'number' => 2,
            'reason' => 2,
            'associated_documents' => [
                ['type' => 1, 'cdc' => $this->invoiceCdc()],
            ],
            'items' => [
                ['code' => 'P001', 'description' => 'Devolución de servicio', 'quantity' => 1, 'unit_price' => 150000],
            ],
            ...$overrides,
        ]);
    }

    public function test_credit_note_is_valid_against_xsd(): void
    {
        $builder = DocumentBuilderFactory::create(Environments::TEST, DocumentBuilderFactory::CREDIT_NOTE, $this->noteData(['transaction_type' => 1]));
        $xml = $builder->getXml();

        $this->assertStringStartsWith('05', $builder->getCdc());
        $this->assertSame('5', $this->value($xml, '//s:iTiDE'));
        $this->assertSame('Nota de crédito electrónica', $this->value($xml, '//s:dDesTiDE'));
        $this->assertSame('Devolución', $this->value($xml, '//s:gCamNCDE/s:dDesMotEmi'));
        $this->assertSame($this->invoiceCdc(), $this->value($xml, '//s:gCamDEAsoc/s:dCdCDERef'));
        $this->assertSame('', $this->value($xml, '//s:iTipTra'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gCamCond)'));
        $this->assertSame('150000', $this->value($xml, '//s:dTotGralOpe'));
    }

    public function test_debit_note_with_printed_invoice_is_valid_against_xsd(): void
    {
        $xml = DocumentBuilderFactory::createDebitNote(Environments::TEST, $this->noteData([
            'reason' => 8,
            'associated_documents' => [
                [
                    'type' => 2,
                    'stamp_number' => '87654321',
                    'establishment' => 1,
                    'emission_point' => 2,
                    'number' => 345,
                    'document_type' => 1,
                    'date' => '2026-11-15',
                ],
            ],
        ]))->getXml();

        $this->assertSame('6', $this->value($xml, '//s:iTiDE'));
        $this->assertSame('Ajuste de precio', $this->value($xml, '//s:dDesMotEmi'));
        $this->assertSame('87654321', $this->value($xml, '//s:dNTimDI'));
        $this->assertSame('002', $this->value($xml, '//s:dPExpDocAso'));
        $this->assertSame('0000345', $this->value($xml, '//s:dNumDocAso'));
        $this->assertSame('Factura', $this->value($xml, '//s:dDTipoDocAso'));
    }

    public function test_note_with_fused_ruc(): void
    {
        $fusedCdc = Cdc::build(1, '80000001', 3, '001', '001', '0000010', 2, '20261101', 1, '000000555');

        $xml = DocumentBuilderFactory::createCreditNote(Environments::TEST, $this->noteData([
            'associated_documents' => [
                ['type' => 1, 'cdc' => $fusedCdc, 'fused_ruc' => '80000001-3'],
            ],
        ]))->getXml();

        $this->assertSame('80000001', $this->value($xml, '//s:dRucFus'));
    }

    public function test_associated_cdc_from_another_issuer_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createCreditNote(Environments::TEST, $this->noteData([
            'associated_documents' => [
                ['type' => 1, 'cdc' => Cdc::build(1, '80000001', 3, '001', '001', '0000010', 2, '20261101', 1, '000000555')],
            ],
        ]));
    }

    public function test_note_without_associated_documents_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createCreditNote(Environments::TEST, $this->noteData(['associated_documents' => []]));
    }

    public function test_note_with_two_associated_documents_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createCreditNote(Environments::TEST, $this->noteData([
            'associated_documents' => [
                ['type' => 1, 'cdc' => $this->invoiceCdc()],
                ['type' => 1, 'cdc' => $this->invoiceCdc()],
            ],
        ]));
    }

    public function test_note_associated_to_a_delivery_note_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createCreditNote(Environments::TEST, $this->noteData([
            'associated_documents' => [
                ['type' => 1, 'cdc' => Cdc::build(7, '80069563', 1, '001', '001', '0000010', 2, '20261101', 1, '000000555')],
            ],
        ]));
    }

    public function test_note_with_unnamed_receiver_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createDebitNote(Environments::TEST, $this->noteData([
            'receiver' => ['nature' => 2, 'operation_type' => 2, 'document_type' => 5],
        ]));
    }

    public function test_invoice_with_fused_ruc_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createInvoice(Environments::TEST, $this->documentData([
            'transaction_type' => 1,
            'associated_documents' => [
                ['type' => 1, 'cdc' => $this->invoiceCdc(), 'fused_ruc' => '80000001'],
            ],
        ]));
    }

    public function test_unnamed_receiver_outside_b2c_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createInvoice(Environments::TEST, $this->documentData([
            'transaction_type' => 1,
            'receiver' => ['nature' => 2, 'operation_type' => 1, 'document_type' => 5],
        ]));
    }
}
