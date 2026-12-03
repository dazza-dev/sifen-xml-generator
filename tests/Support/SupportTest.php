<?php

namespace DazzaDev\SifenXmlGenerator\Tests\Support;

use DazzaDev\SifenXmlGenerator\DataLoader;
use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Support\Amount;
use DazzaDev\SifenXmlGenerator\Support\Cdc;
use DazzaDev\SifenXmlGenerator\Support\CheckDigit;
use DazzaDev\SifenXmlGenerator\Support\QrCode;
use DazzaDev\SifenXmlGenerator\Support\SecurityCode;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_check_digit_of_ruc(): void
    {
        $this->assertSame(7, CheckDigit::calculate('44444401'));
        $this->assertSame(9, CheckDigit::calculate('00000001'));
    }

    public function test_cdc_matches_manual_example(): void
    {
        $cdc = Cdc::build(1, '44444401', 7, '001', '001', '0014528', 2, '20170125', 1, '587326098');

        $this->assertSame('01444444017001001001452822017012515873260988', $cdc);
        $this->assertTrue(Cdc::isValid($cdc));
        $this->assertFalse(Cdc::isValid('01444444017001001001452822017012515873260987'));
    }

    public function test_security_code_has_nine_digits_and_differs_from_number(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $code = SecurityCode::generate('0000001');
            $this->assertMatchesRegularExpression('/^[0-9]{9}$/', $code);
            $this->assertNotSame(1, (int) $code);
        }
    }

    public function test_qr_matches_manual_example(): void
    {
        $url = QrCode::build(
            environment: Environments::PRODUCTION,
            cdc: '01444444017001001001452822017012515873260988',
            emissionDate: '2017-01-25T09:35:17',
            receiverIdName: 'dRucRec',
            receiverId: '88899990',
            totalAmount: '300000',
            totalIva: '27272',
            itemsCount: 2,
            digestValue: 'yzGYhUx1/XYYzksWB+fPR3Qc50c=',
            cscId: '1',
            csc: 'ABCD0000000000000000000000000000'
        );

        $this->assertSame(
            'https://ekuatia.set.gov.py/consultas/qr?nVersion=150&Id=01444444017001001001452822017012515873260988'
            .'&dFeEmiDE=323031372d30312d32355430393a33353a3137&dRucRec=88899990&dTotGralOpe=300000&dTotIVA=27272'
            .'&cItems=2&DigestValue=797a4759685578312f5859597a6b7357422b6650523351633530633d&IdCSC=0001'
            .'&cHashQR=97ddbb3c1e7d65af03a70ffe21f2b34846ab1c89e0566c35222086766b7374ed',
            $url
        );
    }

    public function test_catalogs_can_be_listed(): void
    {
        $catalogs = DataLoader::catalogs();

        $this->assertContains('tipos-documento', $catalogs);
        $this->assertContains('unidades-medida', $catalogs);

        $documents = (new DataLoader('tipos-documento'))->all();
        $this->assertSame('1', (string) $documents[0]['code']);
        $this->assertArrayHasKey('name', $documents[0]);
    }

    public function test_amount_rounds_half_up_and_trims_zeros(): void
    {
        $this->assertSame('27272.72727273', Amount::format(Amount::div('300000', '11')));
        $this->assertSame('27273', Amount::format(Amount::div('300000', '11'), 0));
        $this->assertSame('1501.5', Amount::format(Amount::from(1501.5)));
        $this->assertSame('0', Amount::format(Amount::from(null)));
    }
}
