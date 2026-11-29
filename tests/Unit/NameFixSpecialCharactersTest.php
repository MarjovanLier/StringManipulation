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
 * Tests for StringManipulation::nameFix() with numbers, special characters and complex real-world names.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class NameFixSpecialCharactersTest extends TestCase
{
    /**
     * Formats names that contain numbers and special characters.
     *
     * @throws ExpectationFailedException
     */
    // Names with numbers: ucwords does not capitalise after numbers
    #[Test]
    #[TestWith(['smith2', 'Smith2'])]
    #[TestWith(['john3rd', 'John3rd'])] // ucwords does not see 'd' after '3' as a new word
    #[TestWith(['macbeth4', 'MacBeth4'])]
    // Roman numerals (common in names)
    #[TestWith(['john iii', 'John Iii'])]
    #[TestWith(['william iv', 'William Iv'])]
    // Professional titles
    #[TestWith(['smith jr', 'Smith Jr'])]
    #[TestWith(['jones sr', 'Jones Sr'])]
    // Mixed alphanumeric
    #[TestWith(['a1b2c3', 'A1b2c3'])]
    // Special characters that should be preserved
    #[TestWith(['smith&jones', 'Smith&jones'])] // & creates a word boundary for ucwords
    #[TestWith(['o-brien', 'O-Brien'])] // Different from apostrophe
    public static function namesWithNumbersAndSpecialChars(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats complex real-world name combinations.
     *
     * @throws ExpectationFailedException
     */
    // Complex Spanish names
    #[Test]
    #[TestWith(['maría josé garcía rodríguez', 'Maria Jose Garcia Rodriguez'])]
    #[TestWith(['josé maría de la cruz santos', 'Jose Maria de la Cruz Santos'])]
    // Complex Dutch names
    #[TestWith(['johannes van der van de berg', 'Johannes van der van de Berg'])]
    #[TestWith(['pieter van den van der saar', 'Pieter van den van der Saar'])]
    // Complex Irish/Scottish combinations
    #[TestWith(["seán o'brien macarthur", "Sean O'brien MacArthur"])]
    #[TestWith(["mary mcdonald o'sullivan", "Mary McDonald O'sullivan"])]
    // Professional and academic titles (dots are removed by removeAccents/utf8Ansi)
    #[TestWith(['dr. smith', 'Dr Smith'])]
    #[TestWith(['prof. van der waals', 'Prof van der Waals'])]
    // Multiple prefixes and suffixes
    #[TestWith(["von und zu mcdonald-o'brien jr.", "von Und Zu McDonald-O'brien Jr "])]
    public static function complexRealWorldNames(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Returns numeric-only inputs unchanged.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['123', '123'])]
    #[TestWith(['12345', '12345'])]
    #[TestWith(['0', '0'])]
    #[TestWith(['999999', '999999'])]
    public static function numericInputs(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Returns special-character-only inputs unchanged.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['!@#$%', '!@#$%'])]
    #[TestWith(['& ()', '& ()'])] // & creates a word boundary, ucwords capitalises after it
    #[TestWith(['[]{}', '[]{}'])]
    #[TestWith(['+=/-', '+=/-'])]
    #[TestWith(['~`^', '~`^'])]
    public static function specialCharacterInputs(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }
}
