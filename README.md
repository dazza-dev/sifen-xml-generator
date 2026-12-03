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
- En ambiente de pruebas `dNomEmi` se reemplaza por el texto que exige el MT (validación 1263) y la descripción del primer ítem por el que pide la Guía de Pruebas (`Item::TEST_DESCRIPTION`).
- Si no se envían `payments` en una factura al contado, se informa un pago en efectivo por el total.

Datos opcionales del documento:

| Clave | Descripción |
|---|---|
| `global_discount_percentage` | Descuento global: se aplica a cada ítem como `unit_price * % / 100` (EA004) |
| `advance_condition` | Obligatorio si algún ítem lleva `advance`: 1 anticipo global, 2 anticipo por ítem |
| `obligations` | Hasta 11 códigos de obligaciones afectadas (NT 018), p. ej. `[700, 211]` |
| `transport` | Solo factura: mismo formato que en la nota de remisión, todos los grupos opcionales |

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

### Nota de remisión

`DocumentBuilderFactory::DELIVERY_NOTE` usa emisor, receptor e ítems sin precio (`unit_price` no hace falta) y agrega:

```php
'reason' => 1,          // motivo de emisión: 1 a 14, o 99 con 'reason_description'
'responsible' => 1,     // 1 emisor de la factura … 5 agente de transporte
'km' => 25,             // kilómetros estimados del recorrido
'future_invoice_date' => '2026-12-10', // obligatoria con motivo 1 sin documentos asociados; mes ≤ mes de emisión
// 'freight_cost' => 50000,
'transport' => [
    'type' => 2,                    // 1 propio, 2 tercero
    'modality' => 1,                // 1 terrestre, 2 fluvial, 3 aéreo, 4 multimodal
    'freight_responsible' => 1,
    'start_date' => '2026-12-03',
    'end_date' => '2026-12-04',
    'departure' => ['address' => 'Depósito central', 'house_number' => '100', 'city' => 1],
    'deliveries' => [
        ['address' => 'Sucursal San Lorenzo', 'house_number' => '250', 'city' => 1],
    ],
    'vehicles' => [
        ['type' => 'Camión', 'brand' => 'Mercedes', 'identification_type' => 2, 'plate' => 'ABC1234'],
    ],
    'carrier' => [
        'nature' => 1,              // 1 contribuyente (ruc), 2 no contribuyente (document_type + document_number)
        'ruc' => '80000001-3',
        'name' => 'Transportes S.A.',
        'driver_document_number' => '1234567',
        'driver_name' => 'Juan Pérez',
        'fiscal_address' => 'Avda. Eusebio Ayala 1500',
        'driver_address' => 'Calle 1 entre 2 y 3',
    ],
],
```

- No informa operación comercial, valores de ítems, IVA, condición de operación ni totales.
- `carrier` es opcional solo en transporte terrestre con vehículos identificados por número (`identification_type` 1).
- Transporte aéreo exige `flight_number` en cada vehículo; importación (motivo 5) exige `import_dispatch_number`.
- Traslado entre locales (motivo 7): el RUC del receptor tiene que ser el del emisor.
- Documentos asociados opcionales, solo facturas.

### Eventos

`EventBuilderFactory::create($tipo, $datos)->getXml()` devuelve el `<gGroupGesEve>` sin firmar, validado contra el XSD. Todos llevan `id` (1 a 10 dígitos) y opcionalmente `signature_date`.

| Tipo | Datos |
|---|---|
| `CANCELLATION` | `cdc`, `reason` |
| `DISABLEMENT` | `stamp_number`, `establishment`, `emission_point`, `start_number`, `end_number` (hasta 1000 números), `document_type`, `reason`, `serie` |
| `NOMINATION` | `cdc` de una factura, `reason`, `receiver` (mismos datos que el receptor del DE, no innominado) |
| `TRANSPORT_UPDATE` | `cdc`, `reason` 1 a 4 y según el motivo `delivery`, `driver`, `carrier` o `vehicle` |
| `RECEIPT_NOTIFICATION` | `cdc`, `emission_date`, `receipt_date`, `receiver`, `total_gs` |
| `CONFORMITY` | `cdc`, `type` (1 total, 2 parcial con `receipt_date`) |
| `DISCONFORMITY` | `cdc`, `reason` |
| `UNAWARENESS` | `cdc`, `emission_date`, `receipt_date`, `receiver`, `reason` |

```php
use DazzaDev\SifenXmlGenerator\Factories\EventBuilderFactory;

$xml = EventBuilderFactory::create(EventBuilderFactory::CANCELLATION, [
    'id' => 1,
    'cdc' => '01800695631001001000005022026113010000007777',
    'reason' => 'Error en el precio',
])->getXml();
```

El `receiver` de notificación y desconocimiento es `['type' => 1, 'name' => ..., 'ruc' => ...]` o `['type' => 2, 'name' => ..., 'document_type' => 1, 'document_number' => ...]`.

### Datos de los ítems

| Clave | Por defecto | Descripción |
|---|---|---|
| `unit` | `77` (UNI) | Código de unidad de medida |
| `discount` | `0` | Descuento por unidad, IVA incluido |
| `advance` | `0` | Anticipo por unidad, IVA incluido |
| `advance_cdc` | — | CDC de la factura de anticipo |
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
