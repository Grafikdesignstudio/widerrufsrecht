<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

class Clock
{
    private static ?DateTimeZone $timezone = null;

    public static function setTimezone(DateTimeZone $timezone): void
    {
        self::$timezone = $timezone;
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::$timezone ?? new DateTimeZone('UTC'));
    }

    public static function parse(string $datetime): DateTimeImmutable
    {
        return new DateTimeImmutable($datetime, self::$timezone ?? new DateTimeZone('UTC'));
    }

    public static function format(DateTimeInterface $datetime, string $format = 'Y-m-d H:i:s'): string
    {
        return $datetime->format($format);
    }

    public static function toUtc(DateTimeInterface $datetime): DateTimeImmutable
    {
        if ($datetime instanceof DateTimeImmutable) {
            return $datetime->setTimezone(new DateTimeZone('UTC'));
        }

        return DateTimeImmutable::createFromMutable($datetime)->setTimezone(new DateTimeZone('UTC'));
    }

    public static function addMonths(DateTimeInterface $datetime, int $months): DateTimeImmutable
    {
        if ($datetime instanceof DateTimeImmutable) {
            return $datetime->modify(sprintf('+%d months', $months));
        }

        return DateTimeImmutable::createFromMutable($datetime)->modify(sprintf('+%d months', $months));
    }

    public static function isExpired(DateTimeInterface $datetime): bool
    {
        return $datetime < self::now();
    }

    public static function daysUntilExpiry(DateTimeInterface $datetime): int
    {
        $now = self::now();
        $diff = $now->diff($datetime);

        return $datetime > $now ? $diff->days : -$diff->days;
    }
}
