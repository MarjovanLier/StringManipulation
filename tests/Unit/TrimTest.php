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

    /**
     * Reads "x..y" in the characters as the range from x to y, and leaves out characters that the
     * list does not name, such as the form feed.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['abcxcba', 'a..c', 'x'])]
    #[TestWith(['09x90', '0..9', 'x'])]
    #[TestWith(['a.b.a', 'a..b', '.b.'])]
    #[TestWith(['zaz', 'a..z', ''])]
    #[TestWith(["\fhello\f", " \t\n\r\0\x0B", "\fhello\f"])]
    public static function trimRanges(string $input, string $characters, string $expected): void
    {
        self::assertSame($expected, StringManipulation::trim($input, $characters));
    }

    /**
     * Trims bytes, not characters: a list with a multi-byte character can cut another character
     * in half, and an empty list trims nothing.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(["\xFFhello\xFF", "\xFF", 'hello'])]
    #[TestWith(["\u{E9}x\u{E9}", "\u{E9}", 'x'])]
    #[TestWith(["x\u{A9}", "\u{E9}", "x\xC2"])]
    #[TestWith(['', '', ''])]
    #[TestWith(['hello', '', 'hello'])]
    public static function trimBytes(string $input, string $characters, string $expected): void
    {
        self::assertSame($expected, StringManipulation::trim($input, $characters));
    }

    /**
     * Trims a character that the list names twice, alone or also inside a range.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['bxb', 'bb', 'x'])]
    #[TestWith(['abxba', 'a..cb', 'x'])]
    #[TestWith(["\xFFx\xFF", "\xFF\xFF", 'x'])]
    #[TestWith(['bxb', 'ba..c', 'x'])]
    #[TestWith(["\x80x\x80", "\x80\x7E..\x81", 'x'])]
    public static function trimRepeatedCharacters(string $input, string $characters, string $expected): void
    {
        self::assertSame($expected, StringManipulation::trim($input, $characters));
    }
}
