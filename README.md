# SIFEN XML Generator 🇵🇾

Paquete para generar el XML de los documentos electrónicos (Factura, Autofactura, Nota de crédito, Nota de débito y Nota de remisión) y eventos del SIFEN (Paraguay), según el Manual Técnico v150 y sus notas técnicas.

> En desarrollo.

## Instalación

```bash
composer require dazza-dev/sifen-xml-generator
```

## Uso

```php
use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DazzaDev\SifenXmlGenerator\Factories\DocumentBuilderFactory;

$builder = DocumentBuilderFactory::create(
    environment: Environments::TEST,
    documentType: DocumentBuilderFactory::INVOICE,
    documentData: [
        'date' => '2026-12-02 10:15:30',
        'number' => 1,
        'stamp' => [
            'number' => '12345678',
            'establishment' => '001',
            'emission_point' => '001',
            'start_date' => '2026-01-01',
        ],
        'transaction_type' => 1,
        'issuer' => [
            'ruc' => '80069563-1',
            'taxpayer_type' => 2,
            'name' => 'Empresa S.A.',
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
            'ruc' => '80000001-3',
            'name' => 'Cliente S.A.',
        ],
        'items' => [
            ['code' => 'P001', 'description' => 'Servicio', 'quantity' => 1, 'unit_price' => 150000],
        ],
    ]
);

$xml = $builder->getXml();   // DOMDocument con el <rDE> sin firmar, validado contra el XSD
$cdc = $builder->getCdc();   // 44 dígitos
```

- Departamento y distrito se toman del código de ciudad (`city`) de la tabla geográfica de la DNIT.
- Los subtotales, IVA (incluido gravado parcial, NT 013) y totales se calculan desde los ítems.
- En ambiente de pruebas `dNomEmi` se reemplaza por el texto que exige SIFEN.
- Si no se envían `payments` en una factura al contado, se informa un pago en efectivo por el total.

### Notas de crédito y débito

`DocumentBuilderFactory::CREDIT_NOTE` y `DocumentBuilderFactory::DEBIT_NOTE` usan los mismos datos que la factura, sin `transaction_type` ni pagos, y agregan:

```php
'reason' => 2, // motivo de emisión: 1 a 8
'associated_documents' => [
    ['type' => 1, 'cdc' => '01800695631001001000005022026113010000007777'],
    // Impreso:
    // ['type' => 2, 'stamp_number' => '87654321', 'establishment' => '001', 'emission_point' => '001',
    //  'number' => 345, 'document_type' => 1, 'date' => '2026-11-15'],
],
```

- Llevan un único documento asociado y tiene que ser una factura.
- El CDC asociado tiene que ser del emisor o del RUC fusionado (`fused_ruc`, NT 023).
- No admiten receptor innominado.

### Autofactura

`DocumentBuilderFactory::SELF_INVOICE` no lleva `receiver`: el receptor es el propio emisor. Agrega el vendedor y una constancia electrónica asociada:

```php
'seller' => [
    'nature' => 1,                 // 1 no contribuyente, 2 extranjero
    'document_type' => 1,          // 1 cédula, 2 pasaporte, 3 cédula extranjera, 4 carnet de residencia
    'document_number' => '1234567',
    'name' => 'Juan Pérez',
    'address' => 'Compañía Costa Pucú',
    'city' => 1,
    // 'transaction_address' y 'transaction_city' si la operación fue en otro lugar
],
'associated_documents' => [
    ['type' => 3, 'certificate_type' => 1],
    // Microproductores: ['type' => 3, 'certificate_type' => 2, 'certificate_number' => '...', 'control_code' => '...'],
],
```

- Solo contado, solo PYG (NT 012) y sin descuentos.
- No informa IVA por ítem ni subtotales por afectación.

### Datos de los ítems

| Clave | Por defecto | Descripción |
|---|---|---|
| `unit` | `77` (UNI) | Código de unidad de medida |
| `discount` | `0` | Descuento por unidad, IVA incluido |
| `iva_affectation` | `1` | 1 gravado, 2 exonerado, 3 exento, 4 gravado parcial |
| `iva_rate` | `10` | 5 o 10 |
| `iva_proportion` | — | Porcentaje gravado, solo para gravado parcial |

### Código QR

`QrCode::fromSignedXml($signedXml, Environments::TEST, $cscId, $csc)` arma la URL de `dCarQR` desde el XML ya firmado.

## Pruebas

```bash
composer test
composer analyse
```

## Contribuciones

Contribuciones son bienvenidas. Si encuentras algún error o tienes ideas para mejoras, por favor abre un issue o envía un pull request. Asegúrate de seguir las guías de contribución.

## Autor

SIFEN XML Generator fue creado por [DAZZA](https://github.com/dazza-dev).

## Licencia

Este proyecto está licenciado bajo la [Licencia MIT](https://opensource.org/licenses/MIT).
