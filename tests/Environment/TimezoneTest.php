<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Environment;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function date_default_timezone_get;
use function date_default_timezone_set;

/**
 * Tests that isValidDate() reads dates in UTC whatever the default timezone is.
 *
 * These tests change the default timezone, so they have no golden cases; IsValidDateTest holds
 * the same dates for the default timezone.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class TimezoneTest extends TestCase
{
    /**
     * Accepts a time that the daylight saving change in the default timezone skips.
     *
     * @param non-empty-string $timezone
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['Europe/Amsterdam', '2024-03-31 02:30:00'])]
    #[TestWith(['America/New_York', '2024-03-10 02:30:00'])]
    public static function skippedLocalTimeIsValid(string $timezone, string $date): void
    {
        $default = date_default_timezone_get();
        date_default_timezone_set($timezone);

        try {
            self::assertTrue(StringManipulation::isValidDate($date));
        } finally {
            date_default_timezone_set($default);
        }
    }
}
