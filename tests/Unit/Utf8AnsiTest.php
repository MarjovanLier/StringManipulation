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
 * Tests for StringManipulation::utf8Ansi().
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class Utf8AnsiTest extends TestCase
{
    /**
     * Converts each escaped UTF-8 sequence to its character.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['\\u00c0', 'À'])]
    #[TestWith(['\\u00c1', 'Á'])]
    #[TestWith(['\\u00c2', 'Â'])]
    #[TestWith(['\\u00c3', 'Ã'])]
    #[TestWith(['\\u00c4', 'Ä'])]
    #[TestWith(['\\u00c5', 'Å'])]
    #[TestWith(['\\u00c6', 'Æ'])]
    #[TestWith(['\\u00c7', 'Ç'])]
    #[TestWith(['\\u00c8', 'È'])]
    #[TestWith(['\\u00c9', 'É'])]
    #[TestWith(['\\u00ca', 'Ê'])]
    #[TestWith(['\\u00cb', 'Ë'])]
    #[TestWith(['\\u00cc', 'Ì'])]
    #[TestWith(['\\u00cd', 'Í'])]
    #[TestWith(['\\u00ce', 'Î'])]
    #[TestWith(['\\u00cf', 'Ï'])]
    #[TestWith(['\\u00d1', 'Ñ'])]
    #[TestWith(['\\u00d2', 'Ò'])]
    #[TestWith(['\\u00d3', 'Ó'])]
    #[TestWith(['\\u00d4', 'Ô'])]
    #[TestWith(['\\u00d5', 'Õ'])]
    #[TestWith(['\\u00d6', 'Ö'])]
    #[TestWith(['\\u00d8', 'Ø'])]
    #[TestWith(['\\u00d9', 'Ù'])]
    #[TestWith(['\\u00da', 'Ú'])]
    #[TestWith(['\\u00db', 'Û'])]
    #[TestWith(['\\u00dc', 'Ü'])]
    #[TestWith(['\\u00dd', 'Ý'])]
    #[TestWith(['\\u00df', 'ß'])]
    #[TestWith(['\\u00e0', 'à'])]
    #[TestWith(['\\u00e1', 'á'])]
    #[TestWith(['\\u00e2', 'â'])]
    #[TestWith(['\\u00e3', 'ã'])]
    #[TestWith(['\\u00e4', 'ä'])]
    #[TestWith(['\\u00e5', 'å'])]
    #[TestWith(['\\u00e6', 'æ'])]
    #[TestWith(['\\u00e7', 'ç'])]
    #[TestWith(['\\u00e8', 'è'])]
    #[TestWith(['\\u00e9', 'é'])]
    #[TestWith(['\\u00ea', 'ê'])]
    #[TestWith(['\\u00eb', 'ë'])]
    #[TestWith(['\\u00ec', 'ì'])]
    #[TestWith(['\\u00ed', 'í'])]
    #[TestWith(['\\u00ee', 'î'])]
    #[TestWith(['\\u00ef', 'ï'])]
    #[TestWith(['\\u00f0', 'ð'])]
    #[TestWith(['\\u00f1', 'ñ'])]
    #[TestWith(['\\u00f2', 'ò'])]
    #[TestWith(['\\u00f3', 'ó'])]
    #[TestWith(['\\u00f4', 'ô'])]
    #[TestWith(['\\u00f5', 'õ'])]
    #[TestWith(['\\u00f6', 'ö'])]
    #[TestWith(['\\u00f8', 'ø'])]
    #[TestWith(['\\u00f9', 'ù'])]
    #[TestWith(['\\u00fa', 'ú'])]
    #[TestWith(['\\u00fb', 'û'])]
    #[TestWith(['\\u00fc', 'ü'])]
    #[TestWith(['\\u00fd', 'ý'])]
    #[TestWith(['\\u00ff', 'ÿ'])]
    public static function utf8AnsiMapping(string $utf8, string $ansi): void
    {
        self::assertSame($ansi, StringManipulation::utf8Ansi($utf8));
    }

    /**
     * Returns an empty string for an empty string.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function utf8AnsiEmptyString(): void
    {
        self::assertSame('', StringManipulation::utf8Ansi(''));
    }

    /**
     * Returns an empty string for null input.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function utf8AnsiNullInput(): void
    {
        self::assertSame('', StringManipulation::utf8Ansi(value: null));
    }

    /**
     * Leaves an invalid escape sequence unchanged.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function utf8AnsiInvalidCharacter(): void
    {
        self::assertSame('\uZZZZ', StringManipulation::utf8Ansi('\uZZZZ'));
    }

    /**
     * Converts only the exact lowercase escapes: uppercase hex digits and a cut-off escape stay,
     * and an escape inside text or after another backslash still converts.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(["\x5Cu00E9", "\x5Cu00E9"])]
    #[TestWith(["\x5Cu00e", "\x5Cu00e"])]
    #[TestWith(["\x5C\x5Cu00e9", "\x5C\u{E9}"])]
    #[TestWith(["x\x5Cu00c9y", "x\u{C9}y"])]
    #[TestWith(['', ''])]
    public static function utf8AnsiEscapeEdgeCases(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::utf8Ansi($input));
    }

    /**
     * Returns an empty string when called without an argument.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function utf8AnsiDefaultArgument(): void
    {
        self::assertSame('', StringManipulation::utf8Ansi());
    }
}
