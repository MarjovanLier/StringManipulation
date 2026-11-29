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

    /**
     * Accepts dates in the other numeric formats: unpadded fields, two-digit years, 12-hour clocks,
     * other separators and escaped literals. Each format names a year, a month and a day, or no date
     * field, so the result does not depend on the current date.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['6-9-2023', 'j-n-Y'])]
    #[TestWith(['2023-9-6', 'Y-n-j'])]
    #[TestWith(['99-01-01', 'y-m-d'])]
    #[TestWith(['69-12-31', 'y-m-d'])]
    #[TestWith(['0999-01-01', 'Y-m-d'])]
    #[TestWith(['20230906', 'Ymd'])]
    #[TestWith(['2023/09/06', 'Y/m/d'])]
    #[TestWith(['2023.09.06', 'Y.m.d'])]
    #[TestWith(['06,09,2023', 'd,m,Y'])]
    #[TestWith(['2023 09 06', 'Y m d'])]
    #[TestWith(['2023-09-06T12:30:00', 'Y-m-d\TH:i:s'])]
    #[TestWith(['5:07:09', 'G:i:s'])]
    #[TestWith(['12:30', 'H:i'])]
    #[TestWith(['12:00 AM', 'h:i A'])]
    #[TestWith(['12:00 am', 'g:i a'])]
    #[TestWith(['1:00 PM', 'g:i A'])]
    #[TestWith(['2023-09-06 1:30 pm', 'Y-m-d g:i a'])]
    #[TestWith(['2024-02-29', 'Y-m-d'])]
    #[TestWith(['2000-02-29', 'Y-m-d'])]
    #[TestWith(['', ''])]
    public static function validDatesInOtherFormats(string $date, string $format): void
    {
        self::assertTrue(StringManipulation::isValidDate($date, $format));
    }

    /**
     * Rejects dates in the other numeric formats when a field has the wrong width or case, the
     * separator differs, or the date does not exist.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['06-09-2023', 'j-n-Y'])]
    #[TestWith(['999-01-01', 'Y-m-d'])]
    #[TestWith(['0000-01-01', 'Y-m-d'])]
    #[TestWith(['2023/09/06', 'Y-m-d'])]
    #[TestWith(['05:07:09', 'G:i:s'])]
    #[TestWith(['12:5', 'H:i'])]
    #[TestWith(['1:00 PM', 'g:i a'])]
    #[TestWith(['00:00 AM', 'h:i A'])]
    #[TestWith(['13:00', 'h:i'])]
    #[TestWith(['1900-02-29', 'Y-m-d'])]
    public static function invalidDatesInOtherFormats(string $date, string $format): void
    {
        self::assertFalse(StringManipulation::isValidDate($date, $format));
    }

    /**
     * Rejects malformed input: extra or missing characters, a meridian before the hour, an
     * unknown meridian, out-of-range or unpadded fields, a five-digit year, invalid UTF-8 and
     * non-ASCII digits.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['2023-09-06 ', 'Y-m-d'])]
    #[TestWith([' 2023-09-06', 'Y-m-d'])]
    #[TestWith(['2023-09-06', ''])]
    #[TestWith(['', 'Y-m-d'])]
    #[TestWith(['AM 12:00', 'A g:i'])]
    #[TestWith(['12:00 XM', 'g:i A'])]
    #[TestWith(['2023-13-01', 'Y-m-d'])]
    #[TestWith(['2023-00-10', 'Y-m-d'])]
    #[TestWith(['2023-01-00', 'Y-m-d'])]
    #[TestWith(['10000-01-01', 'Y-m-d'])]
    #[TestWith(['2023-1-1', 'Y-m-d'])]
    #[TestWith(["2023-09-06\xFF", 'Y-m-d'])]
    #[TestWith(["\u{662}\u{660}\u{662}\u{663}-09-06", 'Y-m-d'])]
    public static function malformedDates(string $date, string $format): void
    {
        self::assertFalse(StringManipulation::isValidDate($date, $format));
    }

    /**
     * Reads a space in the format as any run of whitespace, and rejects input that ends before
     * the format does. Only a single space comes back from formatting, so other whitespace fails.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['2023 ', 'Y ', true])]
    #[TestWith([' 2023', ' Y', true])]
    #[TestWith(['2023', 'Y ', false])]
    #[TestWith(['  ', '  ', false])]
    #[TestWith(['12   ', 's   ', false])]
    #[TestWith(["2023\t09", 'Y m', false])]
    #[TestWith(['2023  09', 'Y m', false])]
    #[TestWith(['2023 09', 'Y  m', false])]
    public static function formatWhitespace(string $date, string $format, bool $expected): void
    {
        self::assertSame($expected, StringManipulation::isValidDate($date, $format));
    }

    /**
     * Accepts times that a daylight saving change skips in Europe and America, as the date is
     * read in UTC.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['2024-03-31 02:30:00'])]
    #[TestWith(['2024-03-10 02:30:00'])]
    #[TestWith(['2024-10-27 02:30:00'])]
    public static function datesInUtc(string $date): void
    {
        self::assertTrue(StringManipulation::isValidDate($date));
    }

    /**
     * Reads one time field alone, with the others at 0; reads a two-digit year 00-69 as 20xx and
     * 70-99 as 19xx; and writes the 12-hour clock for afternoon hours and noon.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['05', 'H', true])]
    #[TestWith(['30', 'i', true])]
    #[TestWith(['45', 's', true])]
    #[TestWith(['1970 70', 'Y y', true])]
    #[TestWith(['2069 69', 'Y y', true])]
    #[TestWith(['2070 70', 'Y y', false])]
    #[TestWith(['1969 69', 'Y y', false])]
    #[TestWith(['00-02-29', 'y-m-d', true])]
    #[TestWith(['3:15 PM', 'g:i A', true])]
    #[TestWith(['12:00 PM', 'h:i A', true])]
    #[TestWith(['11:59 AM', 'h:i A', true])]
    public static function fieldRules(string $date, string $format, bool $expected): void
    {
        self::assertSame($expected, StringManipulation::isValidDate($date, $format));
    }
}
