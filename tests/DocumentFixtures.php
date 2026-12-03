<?php

namespace DazzaDev\SifenXmlGenerator\Tests;

use DOMDocument;
use DOMXPath;

/**
 * Shared sample data and XPath helper for document builder tests.
 */
trait DocumentFixtures
{
    /**
     * Base document data with two items taxed at 10%
     */
    private function documentData(array $overrides = []): array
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
}
