<?php

namespace DazzaDev\SifenXmlGenerator\Tests;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Factories\DocumentBuilderFactory;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use DOMDocument;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InvoiceExtrasTest extends TestCase
{
    use DocumentFixtures;

    /**
     * CDC of an advance invoice issued by the fixture issuer
     */
    private function advanceCdc(): string
    {
        return Cdc::build(1, '80069563', 1, '001', '001', '0000040', 2, '20261120', 1, '000000444');
    }

    /**
     * Build an invoice XML with the given overrides
     */
    private function invoiceXml(array $overrides): DOMDocument
    {
        return DocumentBuilderFactory::createInvoice(Environments::TEST, $this->documentData(['transaction_type' => 1, ...$overrides]))->getXml();
    }

    public function test_global_discount_is_applied_to_every_item(): void
    {
        $xml = $this->invoiceXml([
            'global_discount_percentage' => 10,
            'items' => [
                ['code' => 'P001', 'description' => 'Producto', 'quantity' => 2, 'unit_price' => 100000, 'discount' => 5000],
            ],
        ]);

        $this->assertSame('5', $this->value($xml, '//s:dPorcDesIt'));
        $this->assertSame('10000', $this->value($xml, '//s:dDescGloItem'));
        $this->assertSame('170000', $this->value($xml, '//s:dTotOpeItem'));
        $this->assertSame('10000', $this->value($xml, '//s:dTotDesc'));
        $this->assertSame('20000', $this->value($xml, '//s:dTotDescGlotem'));
        $this->assertSame('10', $this->value($xml, '//s:dPorcDescTotal'));
        $this->assertSame('30000', $this->value($xml, '//s:dDescTotal'));
        $this->assertSame('170000', $this->value($xml, '//s:dTotGralOpe'));
        $this->assertSame('15455', $this->value($xml, '//s:dIVA10'));
    }

    public function test_advance_by_item(): void
    {
        $xml = $this->invoiceXml([
            'advance_condition' => 2,
            'associated_documents' => [['type' => 1, 'cdc' => $this->advanceCdc()]],
            'items' => [
                ['code' => 'P001', 'description' => 'Producto', 'quantity' => 1, 'unit_price' => 100000, 'advance' => 40000, 'advance_cdc' => $this->advanceCdc()],
            ],
        ]);

        $this->assertSame('2', $this->value($xml, '//s:iCondAnt'));
        $this->assertSame('Anticipo por Ítem', $this->value($xml, '//s:dDesCondAnt'));
        $this->assertSame($this->advanceCdc(), $this->value($xml, '//s:dCDCAnticipo'));
        $this->assertSame('40000', $this->value($xml, '//s:dAntPreUniIt'));
        $this->assertSame('60000', $this->value($xml, '//s:dTotOpeItem'));
        $this->assertSame('40000', $this->value($xml, '//s:dTotAntItem'));
        $this->assertSame('40000', $this->value($xml, '//s:dAnticipo'));
        $this->assertSame('60000', $this->value($xml, '//s:dTotGralOpe'));
    }

    public function test_global_advance(): void
    {
        $xml = $this->invoiceXml([
            'advance_condition' => 1,
            'items' => [
                ['code' => 'P001', 'description' => 'Producto', 'quantity' => 2, 'unit_price' => 100000, 'advance' => 30000],
            ],
        ]);

        $this->assertSame('0', $this->value($xml, '//s:dAntPreUniIt'));
        $this->assertSame('30000', $this->value($xml, '//s:dAntGloPreUniIt'));
        $this->assertSame('60000', $this->value($xml, '//s:dTotAnt'));
        $this->assertSame('140000', $this->value($xml, '//s:dTotGralOpe'));
    }

    public function test_advance_without_condition_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->invoiceXml([
            'items' => [['code' => 'P001', 'description' => 'Producto', 'quantity' => 1, 'unit_price' => 100000, 'advance' => 30000]],
        ]);
    }

    public function test_reductions_over_the_price_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->invoiceXml([
            'global_discount_percentage' => 50,
            'items' => [['code' => 'P001', 'description' => 'Producto', 'quantity' => 1, 'unit_price' => 100000, 'discount' => 60000]],
        ]);
    }

    public function test_affected_obligations(): void
    {
        $xml = $this->invoiceXml(['obligations' => [700, 211]]);

        $this->assertSame('2', $this->value($xml, 'count(//s:gOpeCom/s:gOblAfe)'));
        $this->assertSame('700', $this->value($xml, '//s:gOblAfe[1]/s:cOblAfe'));
        $this->assertSame('IMPUESTO A LA RENTA EMPRESARIAL - RÉGIMEN GENERAL', $this->value($xml, '//s:gOblAfe[1]/s:dDesOblAfe'));
    }

    public function test_invoice_with_transport(): void
    {
        $xml = $this->invoiceXml([
            'transport' => [
                'modality' => 1,
                'freight_responsible' => 1,
                'deliveries' => [['address' => 'Depósito del cliente', 'city' => 1]],
            ],
        ]);

        $this->assertSame('Terrestre', $this->value($xml, '//s:gTransp/s:dDesModTrans'));
        $this->assertSame('Depósito del cliente', $this->value($xml, '//s:gCamEnt/s:dDirLocEnt'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gCamSal)'));
    }
}
