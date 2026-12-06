<?php

namespace DazzaDev\SifenXmlGenerator\Support;

use DazzaDev\SifenXmlGenerator\Enums\Environments;
use DOMDocument;
use DOMXPath;
use InvalidArgumentException;

/**
 * Builds the KuDE QR URL (dCarQR) of a signed DE, as described in MT §13.8.
 */
class QrCode
{
    /**
     * QR generation version
     */
    public const VERSION = '150';

    /**
     * Build the QR URL from its parameters.
     *
     * @param  string  $receiverIdName  'dRucRec' or 'dNumIDRec'
     * @param  string  $digestValue  Base64 DigestValue of the signature
     */
    public static function build(
        Environments $environment,
        string $cdc,
        string $emissionDate,
        string $receiverIdName,
        string $receiverId,
        string $totalAmount,
        string $totalIva,
        int $itemsCount,
        string $digestValue,
        string $cscId,
        string $csc
    ): string {
        if (! in_array($receiverIdName, ['dRucRec', 'dNumIDRec'], true)) {
            throw new InvalidArgumentException("Parámetro de receptor inválido: {$receiverIdName}.");
        }

        $query = 'nVersion='.self::VERSION
            .'&Id='.$cdc
            .'&dFeEmiDE='.bin2hex($emissionDate)
            .'&'.$receiverIdName.'='.($receiverId === '' ? '0' : $receiverId)
            .'&dTotGralOpe='.($totalAmount === '' ? '0' : $totalAmount)
            .'&dTotIVA='.($totalIva === '' ? '0' : $totalIva)
            .'&cItems='.$itemsCount
            .'&DigestValue='.bin2hex($digestValue)
            .'&IdCSC='.str_pad($cscId, 4, '0', STR_PAD_LEFT);

        $hash = hash('sha256', $query.$csc);

        return $environment->qrUrl().$query.'&cHashQR='.$hash;
    }

    /**
     * Build the QR URL reading the parameters from a signed rDE.
     */
    public static function fromSignedXml(DOMDocument $xml, Environments $environment, string $cscId, string $csc): string
    {
        $xpath = new DOMXPath($xml);
        $xpath->registerNamespace('s', 'http://ekuatia.set.gov.py/sifen/xsd');
        $xpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');

        $value = fn (string $query): string => trim((string) $xpath->evaluate("string({$query})"));

        $digestValue = $value('//ds:Signature/ds:SignedInfo/ds:Reference/ds:DigestValue');
        if ($digestValue === '') {
            throw new InvalidArgumentException('El XML no está firmado: falta DigestValue.');
        }

        $ruc = $value('//s:gDatRec/s:dRucRec');

        return self::build(
            environment: $environment,
            cdc: $value('//s:DE/@Id'),
            emissionDate: $value('//s:gDatGralOpe/s:dFeEmiDE'),
            receiverIdName: $ruc !== '' ? 'dRucRec' : 'dNumIDRec',
            receiverId: $ruc !== '' ? $ruc : $value('//s:gDatRec/s:dNumIDRec'),
            totalAmount: $value('//s:gTotSub/s:dTotGralOpe'),
            totalIva: $value('//s:gTotSub/s:dTotIVA'),
            itemsCount: (int) $xpath->evaluate('count(//s:gDtipDE/s:gCamItem)'),
            digestValue: $digestValue,
            cscId: $cscId,
            csc: $csc
        );
    }
}
