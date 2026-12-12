<?php

declare(strict_types=1);

namespace Shared;

use DateTimeImmutable;

final class DateWindow
{
    public const DAYS = 40;

    public static function earliest(): DateTimeImmutable
    {
        return new DateTimeImmutable('today -' . self::DAYS . ' days');
    }

    public static function latestAppointment(): DateTimeImmutable
    {
        return (new DateTimeImmutable('today +' . self::DAYS . ' days'))->setTime(23, 59, 59);
    }

    public static function containsRecentDate(string $value): bool
    {
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value
            && $date >= self::earliest() && $value <= date('Y-m-d');
    }
}
