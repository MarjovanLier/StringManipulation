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
 * Tests for StringManipulation::trim().
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class TrimTest extends TestCase
{
    /**
     * Trims the given characters from both ends of the input.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith([' hello ', " \t\n\r\0\x0B", 'hello'])]
    #[TestWith(["\thello\t", " \t\n\r\0\x0B", 'hello'])]
    #[TestWith(["\nhello\n", " \t\n\r\0\x0B", 'hello'])]
    #[TestWith(['[hello]', '[]', 'hello'])]
    #[TestWith(['(hello)', '()', 'hello'])]
    #[TestWith(['', " \t\n\r\0\x0B", ''])]
    #[TestWith(['hello', 'z', 'hello'])]
    public static function trim(string $input, string $characters, string $expected): void
    {
        self::assertSame($expected, StringManipulation::trim($input, $characters));
    }
}
