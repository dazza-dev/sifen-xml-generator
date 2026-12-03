<?php

namespace DazzaDev\SifenXmlGenerator\Factories;

use DazzaDev\SifenXmlGenerator\Builders\EventBuilder;
use DazzaDev\SifenXmlGenerator\Models\Events\Cancellation;
use DazzaDev\SifenXmlGenerator\Models\Events\Conformity;
use DazzaDev\SifenXmlGenerator\Models\Events\Disablement;
use DazzaDev\SifenXmlGenerator\Models\Events\Disconformity;
use DazzaDev\SifenXmlGenerator\Models\Events\Nomination;
use DazzaDev\SifenXmlGenerator\Models\Events\ReceiptNotification;
use DazzaDev\SifenXmlGenerator\Models\Events\TransportUpdate;
use DazzaDev\SifenXmlGenerator\Models\Events\Unawareness;
use InvalidArgumentException;

class EventBuilderFactory
{
    /**
     * Issuer events
     */
    public const CANCELLATION = 'cancellation';

    public const DISABLEMENT = 'disablement';

    public const NOMINATION = 'nomination';

    public const TRANSPORT_UPDATE = 'transport-update';

    /**
     * Receiver events
     */
    public const RECEIPT_NOTIFICATION = 'receipt-notification';

    public const CONFORMITY = 'conformity';

    public const DISCONFORMITY = 'disconformity';

    public const UNAWARENESS = 'unawareness';

    /**
     * Create an event builder by event type
     */
    public static function create(string $eventType, array $eventData): EventBuilder
    {
        $event = match ($eventType) {
            self::CANCELLATION => new Cancellation($eventData),
            self::DISABLEMENT => new Disablement($eventData),
            self::NOMINATION => new Nomination($eventData),
            self::TRANSPORT_UPDATE => new TransportUpdate($eventData),
            self::RECEIPT_NOTIFICATION => new ReceiptNotification($eventData),
            self::CONFORMITY => new Conformity($eventData),
            self::DISCONFORMITY => new Disconformity($eventData),
            self::UNAWARENESS => new Unawareness($eventData),
            default => throw new InvalidArgumentException("Unsupported event type: {$eventType}"),
        };

        return new EventBuilder($event);
    }
}
