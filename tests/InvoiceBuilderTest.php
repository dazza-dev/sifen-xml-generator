<?php

namespace DazzaDev\SifenXmlGenerator\Tests;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Factories\DocumentBuilderFactory;
use DazzaDev\SifenXmlGenerator\Models\Issuer;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use DOMDocument;
use DOMXPath;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InvoiceBuilderTest extends TestCase
{
    /**
     * Base invoice data with two items taxed at 10%
     */
    private function invoiceData(array $overrides = []): array
    {
        return array_replace([
            'date' => '2026-12-02 10:15:30',
            'number' => 1,
            'security_code' => '123456789',
            'stamp' => [
                'number' => '12345678',
                'establishment' => '001',
                'emission_point' => '001',
                'start_date' => '2026-01-01',
            ],
            'transaction_type' => 1,
            'issuer' => [
                'ruc' => '80069563',
                'taxpayer_type' => 2,
                'regime_type' => 8,
                'name' => 'Empresa de Prueba S.A.',
                'address' => 'Avda. Mariscal López',
                'house_number' => '1234',
                'city' => 1,
                'phone' => '021123456',
                'email' => 'facturacion@example.com',
                'economic_activities' => [
                    ['code' => '62010', 'description' => 'Actividades de programación informática'],
                ],
            ],
            'receiver' => [
                'nature' => 1,
                'operation_type' => 1,
                'taxpayer_type' => 2,
                'ruc' => '80000001',
                'name' => 'Cliente de Prueba S.A.',
                'address' => 'Calle Palma',
                'house_number' => '100',
                'city' => 1,
                'email' => 'cliente@example.com',
            ],
            'items' => [
                ['code' => 'P001', 'description' => 'Servicio de soporte', 'quantity' => 1, 'unit_price' => 150000],
                ['code' => 'P002', 'description' => 'Licencia mensual', 'quantity' => 1, 'unit_price' => 150000],
            ],
        ], $overrides);
    }

    /**
     * Read a node value from the generated XML
     */
    private function value(DOMDocument $xml, string $path): string
    {
        $xpath = new DOMXPath($xml);
        $xpath->registerNamespace('s', 'http://ekuatia.set.gov.py/sifen/xsd');

        return (string) $xpath->evaluate("string({$path})");
    }

    public function test_invoice_with_iva_10_is_valid_against_xsd(): void
    {
        $builder = DocumentBuilderFactory::create(Environments::TEST, DocumentBuilderFactory::INVOICE, $this->invoiceData());
        $xml = $builder->getXml();
        $cdc = $builder->getCdc();

        $this->assertTrue(Cdc::isValid($cdc));
        $this->assertMatchesRegularExpression('/^0180069563\d00100100000012202612021123456789\d$/', $cdc);
        $this->assertSame($cdc, $this->value($xml, '//s:DE/@Id'));
        $this->assertSame(Issuer::TEST_NAME, $this->value($xml, '//s:gEmis/s:dNomEmi'));
        $this->assertSame('2026-12-02T10:15:30', $this->value($xml, '//s:dFeEmiDE'));
        $this->assertSame('300000', $this->value($xml, '//s:dSub10'));
        $this->assertSame('300000', $this->value($xml, '//s:dTotGralOpe'));
        $this->assertSame('27272', $this->value($xml, '//s:dTotIVA'));
        $this->assertSame('272728', $this->value($xml, '//s:dTBasGraIVA'));
        $this->assertSame('Contado', $this->value($xml, '//s:gCamCond/s:dDCondOpe'));
        $this->assertSame('300000', $this->value($xml, '//s:gPaConEIni/s:dMonTiPag'));
        $this->assertSame('CAPITAL', $this->value($xml, '//s:gEmis/s:dDesDepEmi'));
        $this->assertStringNotContainsString("\n", $xml->saveXML($xml->documentElement));
    }

    public function test_production_keeps_issuer_name(): void
    {
        $xml = DocumentBuilderFactory::createInvoice(Environments::PRODUCTION, $this->invoiceData())->getXml();

        $this->assertSame('Empresa de Prueba S.A.', $this->value($xml, '//s:gEmis/s:dNomEmi'));
    }

    public function test_mixed_iva_affectations(): void
    {
        $xml = DocumentBuilderFactory::createInvoice(Environments::TEST, $this->invoiceData([
            'items' => [
                ['code' => 'A', 'description' => 'Gravado 5%', 'quantity' => 2, 'unit_price' => 52500, 'iva_rate' => 5],
                ['code' => 'B', 'description' => 'Exento', 'quantity' => 1, 'unit_price' => 10000, 'iva_affectation' => 3],
                ['code' => 'C', 'description' => 'Exonerado', 'quantity' => 1, 'unit_price' => 20000, 'iva_affectation' => 2],
                ['code' => 'D', 'description' => 'Gravado parcial', 'quantity' => 1, 'unit_price' => 103000, 'iva_affectation' => 4, 'iva_proportion' => 30],
                ['code' => 'E', 'description' => 'Con descuento', 'quantity' => 3, 'unit_price' => 11000, 'discount' => 1000],
            ],
        ]))->getXml();

        // Partially taxed: base = 100*103000*30/(10000+10*30) = 30000, IVA 3000, exempt 70000
        $this->assertSame('30000', $this->value($xml, '//s:gCamItem[s:dCodInt="D"]/s:gCamIVA/s:dBasGravIVA'));
        $this->assertSame('3000', $this->value($xml, '//s:gCamItem[s:dCodInt="D"]/s:gCamIVA/s:dLiqIVAItem'));
        $this->assertSame('70000', $this->value($xml, '//s:gCamItem[s:dCodInt="D"]/s:gCamIVA/s:dBasExe'));
        $this->assertSame('30000', $this->value($xml, '//s:gCamItem[s:dCodInt="E"]/s:gValorItem/s:gValorRestaItem/s:dTotOpeItem'));

        $this->assertSame('80000', $this->value($xml, '//s:dSubExe'));
        $this->assertSame('20000', $this->value($xml, '//s:dSubExo'));
        $this->assertSame('105000', $this->value($xml, '//s:dSub5'));
        $this->assertSame('63000', $this->value($xml, '//s:dSub10'));
        $this->assertSame('268000', $this->value($xml, '//s:dTotOpe'));
        $this->assertSame('3000', $this->value($xml, '//s:dTotDesc'));
        $this->assertSame('5000', $this->value($xml, '//s:dIVA5'));
        $this->assertSame('5727', $this->value($xml, '//s:dIVA10'));
        $this->assertSame('10727', $this->value($xml, '//s:dTotIVA'));
    }

    public function test_credit_invoice_in_dollars_with_card_payment(): void
    {
        $xml = DocumentBuilderFactory::createInvoice(Environments::TEST, $this->invoiceData([
            'currency' => 'USD',
            'exchange_rate' => 7350.5,
            'operation_condition' => 2,
            'payments' => [
                [
                    'type' => 3,
                    'amount' => 100,
                    'currency' => 'USD',
                    'exchange_rate' => 7350.5,
                    'card' => ['brand' => 1, 'processing' => 1, 'last_digits' => '4321'],
                ],
            ],
            'credit' => [
                'condition' => 2,
                'down_payment' => 100,
                'installments' => [
                    ['amount' => 100.25, 'currency' => 'USD', 'due_date' => '2027-01-02'],
                    ['amount' => 100.25, 'currency' => 'USD', 'due_date' => '2027-02-02'],
                ],
            ],
            'items' => [
                ['code' => 'X', 'description' => 'Equipo', 'quantity' => 1.5, 'unit_price' => 200.33],
            ],
        ]))->getXml();

        $this->assertSame('300.495', $this->value($xml, '//s:dTotOpeItem'));
        $this->assertSame('300.5', $this->value($xml, '//s:dTotGralOpe'));
        $this->assertSame('27.32', $this->value($xml, '//s:dTotIVA'));
        $this->assertSame('2208825', $this->value($xml, '//s:dTotalGs'));
        $this->assertSame('2', $this->value($xml, '//s:gPagCred/s:dCuotas'));
        $this->assertSame('Visa', $this->value($xml, '//s:gPagTarCD/s:dDesDenTarj'));
    }

    public function test_unnamed_receiver_from_7_million_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentBuilderFactory::createInvoice(Environments::TEST, $this->invoiceData([
            'receiver' => ['nature' => 2, 'operation_type' => 2, 'document_type' => 5],
            'items' => [['code' => 'A', 'description' => 'Venta', 'quantity' => 1, 'unit_price' => 7000000]],
        ]));
    }

    public function test_unnamed_receiver_below_limit_is_valid(): void
    {
        $xml = DocumentBuilderFactory::createInvoice(Environments::TEST, $this->invoiceData([
            'receiver' => ['nature' => 2, 'operation_type' => 2, 'document_type' => 5],
        ]))->getXml();

        $this->assertSame('Sin Nombre', $this->value($xml, '//s:dNomRec'));
        $this->assertSame('0', $this->value($xml, '//s:dNumIDRec'));
    }

    public function test_wrong_ruc_check_digit_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $data = $this->invoiceData();
        $data['issuer']['ruc'] = '80069563-0';

        DocumentBuilderFactory::createInvoice(Environments::TEST, $data);
    }

    public function test_missing_required_field_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $data = $this->invoiceData();
        unset($data['transaction_type']);

        DocumentBuilderFactory::createInvoice(Environments::TEST, $data);
    }
}
