<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function str_repeat;
use function strlen;

/**
 * Regression tests for uppercase accent mapping bug fix in StringManipulation.
 *
 * CRITICAL BUG: Previously searchWords('À') returned 'A' instead of 'a'
 * FIX: Pre-computed SEARCH_WORDS_MAPPING constant with lowercase values
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class UppercaseAccentMappingBugFixTest extends TestCase
{
    /**
     * Test that uppercase accented characters in searchWords() properly convert to lowercase.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['À', 'a'])]     // A with grave accent
    #[TestWith(['Á', 'a'])]     // A with acute accent
    #[TestWith(['Â', 'a'])]     // A with circumflex
    #[TestWith(['Ã', 'a'])]     // A with tilde
    #[TestWith(['Ä', 'a'])]     // A with diaeresis
    #[TestWith(['Å', 'a'])]     // A with ring above
    #[TestWith(['Æ', 'ae'])]    // AE ligature
    #[TestWith(['Ç', 'c'])]     // C with cedilla
    #[TestWith(['È', 'e'])]     // E with grave accent
    #[TestWith(['É', 'e'])]     // E with acute accent
    #[TestWith(['Ê', 'e'])]     // E with circumflex
    #[TestWith(['Ë', 'e'])]     // E with diaeresis
    #[TestWith(['Ì', 'i'])]     // I with grave accent
    #[TestWith(['Í', 'i'])]     // I with acute accent
    #[TestWith(['Î', 'i'])]     // I with circumflex
    #[TestWith(['Ï', 'i'])]     // I with diaeresis
    #[TestWith(['Ñ', 'n'])]     // N with tilde
    #[TestWith(['Ò', 'o'])]     // O with grave accent
    #[TestWith(['Ó', 'o'])]     // O with acute accent
    #[TestWith(['Ô', 'o'])]     // O with circumflex
    #[TestWith(['Õ', 'o'])]     // O with tilde
    #[TestWith(['Ö', 'o'])]     // O with diaeresis
    #[TestWith(['Ø', 'o'])]     // O with stroke
    #[TestWith(['Ù', 'u'])]     // U with grave accent
    #[TestWith(['Ú', 'u'])]     // U with acute accent
    #[TestWith(['Û', 'u'])]     // U with circumflex
    #[TestWith(['Ü', 'u'])]     // U with diaeresis
    #[TestWith(['Ý', 'y'])]     // Y with acute accent
    public static function searchWordsUppercaseAccents(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Test mixed case words with uppercase accented characters in searchWords().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['Café', 'cafe'])]
    #[TestWith(['CAFÉ', 'cafe'])]
    #[TestWith(['CaFÉ', 'cafe'])]
    #[TestWith(['Résumé', 'resume'])]
    #[TestWith(['RÉSUMÉ', 'resume'])]
    #[TestWith(['Naïve', 'naive'])]
    #[TestWith(['NAÏVE', 'naive'])]
    #[TestWith(['Zürich', 'zurich'])]
    #[TestWith(['ZÜRICH', 'zurich'])]
    #[TestWith(['München', 'munchen'])]
    #[TestWith(['MÜNCHEN', 'munchen'])]
    #[TestWith(['Ålesund', 'alesund'])]
    #[TestWith(['ÅLESUND', 'alesund'])]
    #[TestWith(['Øresund', 'oresund'])]
    #[TestWith(['ØRESUND', 'oresund'])]
    public static function searchWordsMixedCaseWords(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Test sentences with uppercase accented characters in searchWords().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['À la carte', 'a la carte'])]
    #[TestWith(['Café-Restaurant', 'cafe-restaurant'])]
    #[TestWith(['ÉDITION SPÉCIALE', 'edition speciale'])]
    #[TestWith(['Hôtel de luxe', 'hotel de luxe'])]
    #[TestWith(['UNIVERSITÉ DE PARIS', 'universite de paris'])]
    #[TestWith(['Crème brûlée', 'creme brulee'])]
    #[TestWith(["CHÂTEAU D'YQUEM", "chateau d'yquem"])]
    public static function searchWordsSentences(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Test that removeAccents() properly handles uppercase accented characters.
     *
     * Individual uppercase accented characters should remain uppercase.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['À', 'A'])]     // A with grave accent
    #[TestWith(['Á', 'A'])]     // A with acute accent
    #[TestWith(['Â', 'A'])]     // A with circumflex
    #[TestWith(['Ã', 'A'])]     // A with tilde
    #[TestWith(['Ä', 'A'])]     // A with diaeresis
    #[TestWith(['Å', 'A'])]     // A with ring above
    #[TestWith(['Æ', 'AE'])]    // AE ligature
    #[TestWith(['Ç', 'C'])]     // C with cedilla
    #[TestWith(['È', 'E'])]     // E with grave accent
    #[TestWith(['É', 'E'])]     // E with acute accent
    #[TestWith(['Ê', 'E'])]     // E with circumflex
    #[TestWith(['Ë', 'E'])]     // E with diaeresis
    #[TestWith(['Ì', 'I'])]     // I with grave accent
    #[TestWith(['Í', 'I'])]     // I with acute accent
    #[TestWith(['Î', 'I'])]     // I with circumflex
    #[TestWith(['Ï', 'I'])]     // I with diaeresis
    #[TestWith(['Ñ', 'N'])]     // N with tilde
    #[TestWith(['Ò', 'O'])]     // O with grave accent
    #[TestWith(['Ó', 'O'])]     // O with acute accent
    #[TestWith(['Ô', 'O'])]     // O with circumflex
    #[TestWith(['Õ', 'O'])]     // O with tilde
    #[TestWith(['Ö', 'O'])]     // O with diaeresis
    #[TestWith(['Ø', 'O'])]     // O with stroke
    #[TestWith(['Ù', 'U'])]     // U with grave accent
    #[TestWith(['Ú', 'U'])]     // U with acute accent
    #[TestWith(['Û', 'U'])]     // U with circumflex
    #[TestWith(['Ü', 'U'])]     // U with diaeresis
    #[TestWith(['Ý', 'Y'])]     // Y with acute accent
    public static function removeAccentsUppercaseAccents(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Test mixed case preservation in removeAccents().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['Café', 'Cafe'])]
    #[TestWith(['CaFÉ', 'CaFE'])]
    #[TestWith(['Résumé', 'Resume'])]
    #[TestWith(['RéSuMé', 'ReSuMe'])]
    #[TestWith(['Naïve', 'Naive'])]
    #[TestWith(['NaÏvE', 'NaIvE'])]
    #[TestWith(['Zürich', 'Zurich'])]
    #[TestWith(['ZüRiCh', 'ZuRiCh'])]
    #[TestWith(['München', 'Munchen'])]
    #[TestWith(['MüNcHeN', 'MuNcHeN'])]
    public static function removeAccentsMixedCasePreserved(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Test null input for searchWords().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function searchWordsNullInput(): void
    {
        self::assertNull(StringManipulation::searchWords(words: null));
    }

    /**
     * Test edge cases with unusual Unicode sequences for searchWords().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['', ''])] // Test with empty input
    #[TestWith(['HELLO', 'hello'])] // Test with non-accented uppercase characters (should work as before)
    #[TestWith(['WORLD', 'world'])]
    #[TestWith(['ABC123', 'abc123'])]
    #[TestWith(['TEST!', 'test!'])]
    #[TestWith(['HELLO CAFÉ', 'hello cafe'])] // Test with mixed accented and non-accented uppercase
    #[TestWith(['ÀBCD EFGH', 'abcd efgh'])]
    #[TestWith(['TEST123 RÉSUMÉ', 'test123 resume'])]
    #[TestWith(["\xFF\xFEÀ", "\xFF\xFEa"])] // Malformed with accented char (unusual Unicode)
    #[TestWith(["À\x00\x01", "a\x00\x01"])] // Accented with control chars
    public static function searchWordsNegativeFlow(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Test edge cases with unusual Unicode sequences for removeAccents().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['', ''])] // Test with empty input
    #[TestWith(['HELLO', 'HELLO'])] // Test with non-accented uppercase characters (should remain unchanged)
    #[TestWith(['WORLD', 'WORLD'])]
    #[TestWith(['ABC123', 'ABC123'])]
    #[TestWith(['TEST!', 'TEST!'])]
    #[TestWith(["\xFF\xFE", "\xFF\xFE"])] // Test with malformed Unicode sequences
    #[TestWith(["\x80\x81\x82", "\x80\x81\x82"])]
    #[TestWith(["À\xFF\xFE", "A\xFF\xFE"])]
    public static function removeAccentsNegativeFlow(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::removeAccents($input));
    }

    /**
     * Test very long strings containing uppercase accents for removeAccents().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function removeAccentsLongUppercaseString(): void
    {
        $longAccentString = str_repeat('ÀÆ', times: 1000); // À->A, Æ->AE (net +1 char per 2)
        $result = StringManipulation::removeAccents($longAccentString);
        self::assertStringNotContainsString('À', $result);
        self::assertStringContainsString('A', $result);
        // Length should be longer due to 'AE' replacement for 'Æ' (2000 chars -> 3000 chars)
        self::assertSame(3000, strlen($result));
    }
}
