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
 * Tests for StringManipulation::removeAccents().
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class RemoveAccentsTest extends TestCase
{
    /**
     * Strips diacritics and keeps the letter case.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['áéíóú', 'aeiou'])]
    #[TestWith(['ÁÉÍÓÚ', 'AEIOU'])]
    #[TestWith(['ÄëÖëÜë', 'AeOeUe'])]
    #[TestWith(['Niño', 'Nino'])]
    #[TestWith(['côte d’Ivoire', "cote d'Ivoire"])]
    #[TestWith(['ÀÁÂÃÄÅ', 'AAAAAA'])]
    #[TestWith(['ABCDEF', 'ABCDEF'])]
    public static function removeAccents(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Leaves input without accents unchanged.
     *
     * @throws ExpectationFailedException
     */
    // Passing empty string
    #[Test]
    #[TestWith(['', ''])]
    // Passing numbers
    #[TestWith(['12345', '12345'])]
    // Passing special characters
    #[TestWith(['!@#$%', '!@#$%'])]
    // Passing a string without accents
    #[TestWith(['abcdef', 'abcdef'])]
    public static function removeAccentsNegative(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Collapses double spaces into single spaces.
     *
     * Line 232 & 233 mutations: RemoveArrayItem. Tests that the function correctly handles the '  ' => ' ' mapping in
     * the accentsReplacement array.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['hello  world', 'hello world'])]
    // Test multiple double spaces
    #[TestWith(['a  b  c  d', 'a b c d'])]
    public static function removeAccentsDoubleSpaces(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Converts every accented vowel to its plain form.
     *
     * @throws ExpectationFailedException
     */
    // Lines 194-199 mutations: RemoveArrayItem for Á, À, Â, Ä, Å, Ã
    #[Test]
    #[TestWith(['Café Français', 'Cafe Francais'])]
    #[TestWith(['ÀÁÂÃÄÅ', 'AAAAAA'])]
    #[TestWith(['àáâãäå', 'aaaaaa'])]
    // Lines 200-201 mutations: RemoveArrayItem for É, È, Ê, Ë
    #[TestWith(['ÉÈÊË', 'EEEE'])]
    #[TestWith(['éèêë', 'eeee'])]
    // Lines 202-203 mutations: RemoveArrayItem for Í, Ì, Î, Ï
    #[TestWith(['ÍÌÎÏ', 'IIII'])]
    #[TestWith(['íìîï', 'iiii'])]
    // Lines 204-206 mutations: RemoveArrayItem for Ó, Ò, Ô, Ö, Õ, Ø
    #[TestWith(['ÓÒÔÖÕØ', 'OOOOOO'])]
    #[TestWith(['óòôöõø', 'oooooo'])]
    // Lines 207-208 mutations: RemoveArrayItem for Ú, Ù, Û, Ü
    #[TestWith(['ÚÙÛÜ', 'UUUU'])]
    #[TestWith(['úùûü', 'uuuu'])]
    public static function removeAccentsVowels(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Converts special Nordic and Germanic characters.
     *
     * @throws ExpectationFailedException
     */
    // Test basic umlaut conversion (Ä->A, not Ä->Ae)
    #[Test]
    #[TestWith(['Ä', 'A'])]
    #[TestWith(['ä', 'a'])]
    #[TestWith(['Ö', 'O'])]
    #[TestWith(['ö', 'o'])]
    #[TestWith(['Ü', 'U'])]
    #[TestWith(['ü', 'u'])]
    #[TestWith(['ß', 's'])]
    public static function removeAccentsNordicGermanic(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Converts the C, N and Y special characters.
     *
     * @throws ExpectationFailedException
     */
    // Lines 219-222 mutations: RemoveArrayItem for Ç, ç, Ñ, ñ
    #[Test]
    #[TestWith(['Ç', 'C'])]
    #[TestWith(['ç', 'c'])]
    #[TestWith(['Ñ', 'N'])]
    #[TestWith(['ñ', 'n'])]
    // Lines 223-224 mutations: RemoveArrayItem for Ý, ý, ÿ
    #[TestWith(['Ý', 'Y'])]
    #[TestWith(['ý', 'y'])]
    #[TestWith(['ÿ', 'y'])]
    public static function removeAccentsConsonantsAndY(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Converts special ligatures and symbols.
     *
     * @throws ExpectationFailedException
     */
    // Test ligatures: Æ, æ, Œ, œ (these DO convert to double letters)
    #[Test]
    #[TestWith(['Æ', 'AE'])]
    #[TestWith(['æ', 'ae'])]
    #[TestWith(['Œ', 'OE'])]
    #[TestWith(['œ', 'oe'])]
    // Test Eth character (Ð->D, not ð->d; lowercase ð is not in the mapping)
    #[TestWith(['Ð', 'D'])]
    // Test curly apostrophe conversion
    #[TestWith(["côte d'Ivoire", "cote d'Ivoire"])]
    public static function removeAccentsLigatures(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Works on bytes: a lone UTF-8 lead byte and other invalid bytes stay, and the two-space key
     * maps each pair once, as strtr() never scans its output again.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(["\xC3", "\xC3"])]
    #[TestWith(["\xC3\xA9\xFF", "e\xFF"])]
    #[TestWith(['a  b', 'a b'])]
    #[TestWith(['a   b', 'a  b'])]
    #[TestWith(['', ''])]
    public static function removeAccentsByteEdgeCases(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }
}
