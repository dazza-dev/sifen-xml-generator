<?php

namespace DazzaDev\SifenXmlGenerator\Tests;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Factories\DocumentBuilderFactory;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SelfInvoiceBuilderTest extends TestCase
{
    use DocumentFixtures;

    /**
     * Base self-invoice data
     */
    private function selfInvoiceData(array $overrides = []): array
    {
        $data = $this->documentData([
            'number' => 3,
            'transaction_type' => 1,
            'seller' => [
                'nature' => 1,
                'document_type' => 1,
                'document_number' => '1234567',
                'name' => 'Juan Pérez',
                'address' => 'Compañía Costa Pucú',
                'city' => 1,
            ],
            'associated_documents' => [
                ['type' => 3, 'certificate_type' => 1],
            ],
            'items' => [
                ['code' => 'G001', 'description' => 'Mandioca', 'unit' => 83, 'quantity' => 2, 'unit_price' => 50000],
            ],
            ...$overrides,
        ]);
        unset($data['receiver']);

        return $data;
    }

    public function test_self_invoice_is_valid_against_xsd(): void
    {
        $builder = DocumentBuilderFactory::create(Environments::TEST, DocumentBuilderFactory::SELF_INVOICE, $this->selfInvoiceData());
        $xml = $builder->getXml();

        $this->assertTrue(Cdc::isValid($builder->getCdc()));
        $this->assertSame('4', $this->value($xml, '//s:iTiDE'));
        $this->assertSame('Autofactura electrónica', $this->value($xml, '//s:dDesTiDE'));
        $this->assertSame('1', $this->value($xml, '//s:gDatRec/s:iNatRec'));
        $this->assertSame('2', $this->value($xml, '//s:gDatRec/s:iTiOpe'));
        $this->assertSame('80069563', $this->value($xml, '//s:gDatRec/s:dRucRec'));
        $this->assertSame('Juan Pérez', $this->value($xml, '//s:gCamAE/s:dNomVen'));
        $this->assertSame('Compañía Costa Pucú', $this->value($xml, '//s:gCamAE/s:dDirProv'));
        $this->assertSame('0', $this->value($xml, 'count(//s:gCamIVA)'));
        $this->assertSame('0', $this->value($xml, 'count(//s:dSubExe)'));
        $this->assertSame('0', $this->value($xml, 'count(//s:dTotIVA)'));
        $this->assertSame('100000', $this->value($xml, '//s:dTotOpe'));
        $this->assertSame('100000', $this->value($xml, '//s:dTotGralOpe'));
        $this->assertSame('Contado', $this->value($xml, '//s:gCamCond/s:dDCondOpe'));
        $this->assertSame('Constancia de no ser contribuyente', $this->value($xml, '//s:gCamDEAsoc/s:dDesTipCons'));
    }

    public function test_self_invoice_with_microproducer_certificate(): void
    {
        $xml = DocumentBuilderFactory::createSelfInvoice(Environments::TEST, $this->selfInvoiceData([
            'associated_documents' => [
                ['type' => 3, 'certificate_type' => 2, 'certificate_number' => '12345678901', 'control_code' => 'AB12CD34'],
            ],
        ]))->getXml();

        $this->assertSame('12345678901', $this->value($xml, '//s:dNumCons'));
        $this->assertSame('AB12CD34', $this->value($xml, '//s:dNumControl'));
    }

    public function test_self_invoice_in_foreign_currency_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createSelfInvoice(Environments::TEST, $this->selfInvoiceData(['currency' => 'USD', 'exchange_rate' => 7300]));
    }

    public function test_self_invoice_on_credit_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createSelfInvoice(Environments::TEST, $this->selfInvoiceData(['operation_condition' => 2]));
    }

    public function test_self_invoice_without_certificate_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createSelfInvoice(Environments::TEST, $this->selfInvoiceData([
            'associated_documents' => [
                ['type' => 2, 'stamp_number' => '87654321', 'establishment' => 1, 'emission_point' => 1, 'number' => 1, 'document_type' => 1, 'date' => '2026-11-15'],
            ],
        ]));
    }

    public function test_self_invoice_with_discount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createSelfInvoice(Environments::TEST, $this->selfInvoiceData([
            'items' => [['code' => 'G001', 'description' => 'Mandioca', 'quantity' => 1, 'unit_price' => 50000, 'discount' => 1000]],
        ]));
    }

    public function test_invoice_with_certificate_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createInvoice(Environments::TEST, $this->documentData([
            'transaction_type' => 1,
            'associated_documents' => [['type' => 3, 'certificate_type' => 1]],
        ]));
    }
}
