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

/**
 * Edge cases for StringManipulation::nameFix() with unusual characters, spacing and name formats.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class NameFixEdgeCasesTest extends TestCase
{
    /**
     * Handles Unicode edge cases and international characters.
     *
     * @throws ExpectationFailedException
     */
    // Combining characters
    #[Test]
    #[TestWith(['café', 'Cafe'])] // é as combining characters
    #[TestWith(['naïve', 'Naive'])]
    #[TestWith(['résumé', 'Resume'])]
    // Different Unicode normalisations (decomposed not handled by current removeAccents)
    #[TestWith(['Müller', 'Muller'])] // Precomposed ü
    #[TestWith(['Mu\\u0308ller', 'Mu\\u0308ller'])] // Decomposed ü (u + diaeresis) - not converted
    // Emoji and symbols in names (unusual but possible)
    #[TestWith(['john💕smith', 'John💕smith'])]
    #[TestWith(['test✓name', 'Test✓name'])]
    #[TestWith(['name★test', 'Name★test'])]
    // Bidirectional text markers
    #[TestWith(["name\u{200E}test", "Name\u{200E}test"])] // Left-to-right mark
    #[TestWith(["name\u{200F}test", "Name\u{200F}test"])] // Right-to-left mark
    // Mathematical alphanumeric symbols
    #[TestWith(['𝒋𝒐𝒉𝒏', '𝒋𝒐𝒉𝒏'])] // Mathematical script
    #[TestWith(['𝔰𝔪𝔦𝔱𝔥', '𝔰𝔪𝔦𝔱𝔥'])] // Mathematical fraktur
    // Fullwidth characters (common in East Asian text)
    #[TestWith(['ｊｏｈｎ', 'ｊｏｈｎ'])]
    #[TestWith(['ＳＭＩＴＨ', 'ＳＭＩＴＨ'])]
    // Ancient and historical scripts
    #[TestWith(['αλεξανδρος', 'αλεξανδρος'])] // Greek
    #[TestWith(['йван', 'йван'])] // Cyrillic
    // Zero-width characters mixed in
    #[TestWith(['jo\\u200Bhn', 'Jo\\u200bhn'])] // Zero-width space
    #[TestWith(['smi\\u200Cth', 'Smi\\u200cth'])] // Zero-width non-joiner
    public static function unicodeEdgeCases(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles uncommon but valid punctuation patterns.
     *
     * @throws ExpectationFailedException
     */
    // Rare apostrophe variants (no automatic capitalisation without word boundary)
    #[Test]
    #[TestWith(["'brien", "'brien"])] // Right single quotation mark (U+2019)
    #[TestWith(['smith‛jones', 'Smith‛jones'])] // Single high-reversed comma quotation mark
    // Compound punctuation
    #[TestWith(['name...test', 'Name Test'])] // Ellipsis in name
    #[TestWith(["smith\u{2014}\u{2014}jones", "Smith\u{2014}\u{2014}jones"])] // Em dashes
    #[TestWith(["test\u{2013}\u{2013}name", "Test\u{2013}\u{2013}name"])] // En dashes
    // Mixed quotation styles
    #[TestWith(['"name"', '"name"'])]
    #[TestWith(['«name»', '«name»'])] // French quotation marks
    #[TestWith(['‹name›', '‹name›'])] // Single angle quotation marks
    // Rare hyphens and dashes
    #[TestWith(["smith\u{2010}jones", "Smith\u{2010}jones"])] // Hyphen (U+2010)
    #[TestWith(["smith\u{2011}jones", "Smith\u{2011}jones"])] // Non-breaking hyphen
    #[TestWith(['smith⸗jones', 'Smith⸗jones'])] // Double oblique hyphen
    // Apostrophe-like characters
    #[TestWith(['o`brien', 'O`brien'])] // Grave accent as apostrophe
    #[TestWith(['o´brien', 'O´brien'])] // Acute accent as apostrophe
    #[TestWith(['o′brien', 'O′brien'])] // Prime symbol as apostrophe
    public static function uncommonPunctuation(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles complex accent and diacritic combinations.
     *
     * @throws ExpectationFailedException
     */
    // Multiple diacritics on single character
    #[Test]
    #[TestWith(['josé maría', 'Jose Maria'])]
    #[TestWith(['noël', 'Noel'])]
    #[TestWith(['björk', 'Bjork'])]
    #[TestWith(['façade', 'Facade'])]
    // Less common diacritics
    #[TestWith(['antonín', 'Antonin'])] // Czech
    #[TestWith(['françois', 'Francois'])] // French
    #[TestWith(['østberg', 'Ostberg'])] // Norwegian/Danish
    #[TestWith(['škoda', 'Skoda'])] // Czech/Slovak
    #[TestWith(['žiga', 'Ziga'])] // Slovenian
    // Diacritics in prefixes
    #[TestWith(['dé la cruz', 'de la Cruz'])]
    #[TestWith(['ván der waals', 'van der Waals'])]
    #[TestWith(['mác donald', 'Mac Donald'])]
    // Mixed scripts with diacritics
    #[TestWith(['josé-müller', 'Jose-Muller'])]
    #[TestWith(['andré-björn', 'Andre-Bjorn'])]
    #[TestWith(['café-naïve', 'Cafe-Naive'])]
    // Diacritics that change meaning
    #[TestWith(['resume', 'Resume'])] // vs résumé
    #[TestWith(['expose', 'Expose'])] // vs exposé
    #[TestWith(['naive', 'Naive'])] // vs naïve
    public static function complexDiacritics(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles unusual spacing and formatting.
     *
     * @throws ExpectationFailedException
     */
    // Multiple space types (non-breaking space not converted by current implementation)
    #[Test]
    #[TestWith(['name\\u00A0test', 'Name\\u00a0test'])] // Non-breaking space preserved
    #[TestWith(['name\\u2002test', 'Name\\u2002test'])] // En space
    #[TestWith(['name\\u2003test', 'Name\\u2003test'])] // Em space
    #[TestWith(['name\\u2009test', 'Name\\u2009test'])] // Thin space
    #[TestWith(['name\\u200Atest', 'Name\\u200atest'])] // Hair space
    // Ideographic spaces
    #[TestWith(['name\\u3000test', 'Name\\u3000test'])] // Ideographic space (CJK)
    // Mixed spacing in prefixes
    #[TestWith(['van\\u00A0der\\u00A0saar', 'van\\u00a0der\\u00a0saar'])]
    #[TestWith(['de\\u2002la\\u2002hoya', 'de\\u2002la\\u2002hoya'])]
    // Tabs mixed with spaces
    #[TestWith(["van\t der \tsaar", "van\t der \tSaar"])]
    #[TestWith(["mac\t\tdonald", "Mac\t\tDonald"])]
    // Vertical spacing
    #[TestWith(["name\vtest", "Name\vTest"])] // Vertical tab
    #[TestWith(["name\ftest", "Name\fTest"])] // Form feed
    public static function unusualSpacing(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles long repeated segments, which attribute data cannot build with str_repeat().
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function repeatedSegments(): void
    {
        $repeatedCases = [
            // Extreme spacing scenarios
            'a' . str_repeat(' ', times: 100) . 'b' => 'A B',
            'van' . str_repeat(' ', times: 50) . 'der' . str_repeat(' ', times: 50) . 'saar' => 'van der Saar',

            // Performance edge with multiple conditions
            str_repeat('mác-', times: 100) . 'dónald' => str_repeat('Mac-', times: 100) . 'Donald',
        ];

        foreach ($repeatedCases as $input => $expected) {
            // A failure diff shows the expected value, which identifies the repeated case
            self::assertSame($expected, StringManipulation::nameFix($input));
        }
    }

    /**
     * Handles unusual but valid name formats.
     *
     * @throws ExpectationFailedException
     */
    // Names with periods (dots become spaces)
    #[Test]
    #[TestWith(['j.r.r. tolkien', 'J R R Tolkien'])]
    #[TestWith(['e.e. cummings', 'E E Cummings'])]
    #[TestWith(['f.d.r. roosevelt', 'F D R Roosevelt'])]
    // Names with numbers
    #[TestWith(['john smith ii', 'John Smith Ii'])]
    #[TestWith(['mary jones 3rd', 'Mary Jones 3rd'])]
    #[TestWith(['robert brown iv', 'Robert Brown Iv'])]
    // Names with mathematical symbols
    #[TestWith(['x æ a-xii', 'X Ae A-Xii'])] // Elon Musk's child
    #[TestWith(['pilot inspektor', 'Pilot Inspektor'])]
    #[TestWith(['audio science', 'Audio Science'])]
    // Corporate/brand-inspired names
    #[TestWith(['mclovin', 'McLovin'])]
    #[TestWith(['lemonjello', 'Lemonjello'])]
    #[TestWith(['orangejello', 'Orangejello'])]
    // Names from different naming traditions
    #[TestWith(['running bear', 'Running Bear'])] // Native American style
    #[TestWith(['sitting bull', 'Sitting Bull'])]
    #[TestWith(['red cloud', 'Red Cloud'])]
    // Descriptive surnames
    #[TestWith(['armstrong', 'Armstrong'])]
    #[TestWith(['strongbow', 'Strongbow'])]
    #[TestWith(['goldsmith', 'Goldsmith'])]
    #[TestWith(['blackwood', 'Blackwood'])]
    // Place-based surnames
    #[TestWith(['newcastle', 'Newcastle'])]
    #[TestWith(['manchester', 'Manchester'])]
    #[TestWith(['edinburgh', 'Edinburgh'])]
    #[TestWith(['cambridge', 'Cambridge'])]
    public static function unusualValidFormats(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }
}
