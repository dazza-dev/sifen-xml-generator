<?php

namespace DazzaDev\SifenXmlGenerator\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Date formatting in SIFEN time.
 */
class Date
{
    /**
     * SIFEN time zone
     */
    public const TIMEZONE = 'America/Asuncion';

    /**
     * Normalize a date to the SIFEN format AAAA-MM-DDThh:mm:ss in Asunción time
     */
    public static function format(string|DateTimeInterface $date): string
    {
        $timezone = new DateTimeZone(self::TIMEZONE);
        $value = $date instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($date)->setTimezone($timezone)
            : new DateTimeImmutable($date, $timezone);

        return $value->format('Y-m-d\TH:i:s');
    }
}
