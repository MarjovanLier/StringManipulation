<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use PHPUnit\Framework\Attributes\Test;

/**
 * Tests for the private StringManipulation::isValidTimePart() method.
 *
 * These tests use Reflection to directly test defensive validation code
 * that is otherwise unreachable through the public API due to DateTime's
 * lenient parsing catching most invalid dates earlier.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class IsValidTimePartTest extends TestCase
{
    /**
     * Accepts logically valid date and time parts.
     *
     * @param array{year: int, month: int, day: int, hour: int, minute: int, second: int} $dateParts
     *
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    // Valid date and time parts
    #[Test]
    #[TestWith([['year' => 2023, 'month' => 9, 'day' => 6, 'hour' => 12, 'minute' => 30, 'second' => 45]])]
    // Feb 29, 2024 is valid (2024 is a leap year)
    #[TestWith([['year' => 2024, 'month' => 2, 'day' => 29, 'hour' => 0, 'minute' => 0, 'second' => 0]])]
    // The last valid value of each time part
    #[TestWith([['year' => 2023, 'month' => 12, 'day' => 31, 'hour' => 23, 'minute' => 59, 'second' => 59]])]
    public static function validParts(array $dateParts): void
    {
        self::assertTrue(self::isValidTimePart($dateParts));
    }

    /**
     * Rejects date parts that fail checkdate() and time parts out of range.
     *
     * @param array{year: int, month: int, day: int, hour: int, minute: int, second: int} $dateParts
     *
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    // February 30th is not a valid date
    #[Test]
    #[TestWith([['year' => 2023, 'month' => 2, 'day' => 30, 'hour' => 12, 'minute' => 30, 'second' => 45]])]
    // Hour 25 is invalid
    #[TestWith([['year' => 2023, 'month' => 9, 'day' => 6, 'hour' => 25, 'minute' => 30, 'second' => 45]])]
    // Minute 60 is invalid
    #[TestWith([['year' => 2023, 'month' => 9, 'day' => 6, 'hour' => 12, 'minute' => 60, 'second' => 45]])]
    // Feb 29, 2023 is invalid (2023 is not a leap year)
    #[TestWith([['year' => 2023, 'month' => 2, 'day' => 29, 'hour' => 12, 'minute' => 0, 'second' => 0]])]
    // Month 0 is invalid
    #[TestWith([['year' => 2023, 'month' => 0, 'day' => 15, 'hour' => 12, 'minute' => 30, 'second' => 0]])]
    // Month 13 is invalid
    #[TestWith([['year' => 2023, 'month' => 13, 'day' => 15, 'hour' => 12, 'minute' => 30, 'second' => 0]])]
    // Negative hour is invalid
    #[TestWith([['year' => 2023, 'month' => 9, 'day' => 6, 'hour' => -1, 'minute' => 30, 'second' => 0]])]
    // Negative minute is invalid
    #[TestWith([['year' => 2023, 'month' => 9, 'day' => 6, 'hour' => 12, 'minute' => -1, 'second' => 0]])]
    // Hour 24 and second 60 are the first values past each upper bound
    #[TestWith([['year' => 2023, 'month' => 9, 'day' => 6, 'hour' => 24, 'minute' => 0, 'second' => 0]])]
    #[TestWith([['year' => 2023, 'month' => 9, 'day' => 6, 'hour' => 12, 'minute' => 30, 'second' => 60]])]
    public static function invalidParts(array $dateParts): void
    {
        self::assertFalse(self::isValidTimePart($dateParts));
    }

    /**
     * Applies the calendar rules of checkdate(): a 30-day month has no 31st, and a century year
     * is a leap year only when it divides by 400.
     *
     * @param array{year: int, month: int, day: int, hour: int, minute: int, second: int} $dateParts
     *
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    #[Test]
    #[TestWith([['year' => 2023, 'month' => 4, 'day' => 31, 'hour' => 0, 'minute' => 0, 'second' => 0], false])]
    #[TestWith([['year' => 2023, 'month' => 4, 'day' => 30, 'hour' => 0, 'minute' => 0, 'second' => 0], true])]
    #[TestWith([['year' => 2023, 'month' => 11, 'day' => 31, 'hour' => 0, 'minute' => 0, 'second' => 0], false])]
    #[TestWith([['year' => 1900, 'month' => 2, 'day' => 29, 'hour' => 0, 'minute' => 0, 'second' => 0], false])]
    #[TestWith([['year' => 2000, 'month' => 2, 'day' => 29, 'hour' => 0, 'minute' => 0, 'second' => 0], true])]
    public static function calendarRules(array $dateParts, bool $expected): void
    {
        self::assertSame($expected, self::isValidTimePart($dateParts));
    }

    /**
     * Calls the private method through reflection.
     *
     * @param array{year: int, month: int, day: int, hour: int, minute: int, second: int} $dateParts
     *
     * @throws ReflectionException
     */
    private static function isValidTimePart(array $dateParts): mixed
    {
        $reflectionClass = new ReflectionClass(StringManipulation::class);

        return $reflectionClass->getMethod('isValidTimePart')->invoke(null, $dateParts);
    }
}
