<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Tests for StringManipulation::isValidDate().
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class IsValidDateTest extends TestCase
{
    /**
     * Accepts dates that match the format and exist on the calendar.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['2023-09-06 12:30:00', 'Y-m-d H:i:s'])]
    #[TestWith(['06-09-2023', 'd-m-Y'])]
    #[TestWith(['2023-09-06', 'Y-m-d'])]
    #[TestWith(['2012-02-28', 'Y-m-d'])]
    #[TestWith(['00:00:00', 'H:i:s'])]
    #[TestWith(['23:59:59', 'H:i:s'])]
    #[TestWith(['29-02-2012', 'd-m-Y'])]
    #[TestWith(['28-02-2023', 'd-m-Y'])]
    #[TestWith(['2023-02-28', 'Y-m-d'])]
    public static function validDates(string $date, string $format): void
    {
        self::assertTrue(StringManipulation::isValidDate($date, $format));
    }

    /**
     * Rejects dates that do not match the format or do not exist on the calendar.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['2023-09-06 12:30:00', 'Y-m-d'])]
    #[TestWith(['2023-09-06', 'd-m-Y'])]
    #[TestWith(['06-09-2023', 'Y-m-d'])]
    #[TestWith(['2012-02-30 12:12:12', 'Y-m-d H:i:s'])]
    #[TestWith(['2012-02-30 25:12:12', 'Y-m-d H:i:s'])]
    #[TestWith(['24:00:00', 'H:i:s'])]
    #[TestWith(['23:60:00', 'H:i:s'])]
    #[TestWith(['23:59:60', 'H:i:s'])]
    #[TestWith(['30-02-2012', 'd-m-Y'])]
    #[TestWith(['31-04-2023', 'd-m-Y'])]
    #[TestWith(['2012-02-30 12:12:12', 'Y-m-d H:i:s'])]
    #[TestWith(['2012-02-28 24:12:12', 'Y-m-d H:i:s'])]
    #[TestWith(['2012-02-28 23:60:12', 'Y-m-d H:i:s'])]
    #[TestWith(['2012-02-28 23:59:60', 'Y-m-d H:i:s'])]
    #[TestWith(['0000-00-00 12:30:00', 'Y-m-d H:i:s'])]
    #[TestWith(['2023-09-06 12:61:12', 'Y-m-d H:i:s'])]
    #[TestWith(['2023-09-06 12:59:61', 'Y-m-d H:i:s'])]
    #[TestWith(['2023-09-06 25:30:00', 'Y-m-d H:i:s'])]
    #[TestWith(['2023-02-30 12:30:00', 'Y-m-d H:i:s'])]
    #[TestWith(['2023-02-30', 'Y-m-d'])]
    #[TestWith(['25:30:00', 'H:i:s'])]
    #[TestWith(['12:61:00', 'H:i:s'])]
    #[TestWith(['12:59:61', 'H:i:s'])]
    public static function invalidDates(string $date, string $format): void
    {
        self::assertFalse(StringManipulation::isValidDate($date, $format));
    }
}
