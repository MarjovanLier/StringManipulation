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
 * Happy path tests for StringManipulation::nameFix() with international names and common prefixes.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class NameFixComprehensiveTest extends TestCase
{
    /**
     * Formats Scottish and Irish name prefixes (Mac/Mc variations).
     *
     * @throws ExpectationFailedException
     */
    // Mac prefixes
    #[Test]
    #[TestWith(['macarthur', 'MacArthur'])]
    #[TestWith(['MACARTHUR', 'MacArthur'])]
    #[TestWith(['macbeth', 'MacBeth'])]
    #[TestWith(['maccallum', 'MacCallum'])]
    #[TestWith(['macdonald', 'MacDonald'])]
    #[TestWith(['macgregor', 'MacGregor'])]
    #[TestWith(['machale', 'MacHale'])]
    #[TestWith(['macintosh', 'MacIntosh'])]
    #[TestWith(['macjones', 'MacJones'])]
    #[TestWith(['mackenzie', 'MacKenzie'])]
    #[TestWith(['maclean', 'MacLean'])]
    #[TestWith(['macmillan', 'MacMillan'])]
    #[TestWith(['macneil', 'MacNeil'])]
    #[TestWith(['macpherson', 'MacPherson'])]
    #[TestWith(['macqueen', 'MacQueen'])]
    #[TestWith(['macrae', 'MacRae'])]
    // Mc prefixes
    #[TestWith(['mcdonald', 'McDonald'])]
    #[TestWith(['MCDONALD', 'McDonald'])]
    #[TestWith(['mcbride', 'McBride'])]
    #[TestWith(['mccallum', 'McCallum'])]
    #[TestWith(['mcdermott', 'McDermott'])]
    #[TestWith(['mcgregor', 'McGregor'])]
    #[TestWith(['mckenzie', 'McKenzie'])]
    #[TestWith(['mclean', 'McLean'])]
    #[TestWith(['mcmillan', 'McMillan'])]
    #[TestWith(['mcneil', 'McNeil'])]
    #[TestWith(['mcpherson', 'McPherson'])]
    // Edge cases with spacing
    #[TestWith(['mac donald', 'Mac Donald'])]
    #[TestWith(['mc donald', 'Mc Donald'])]
    #[TestWith(['mac arthur', 'Mac Arthur'])]
    #[TestWith(['mc arthur', 'Mc Arthur'])]
    // Mixed case variations
    #[TestWith(['MacArthur', 'MacArthur'])]
    #[TestWith(['McArthur', 'McArthur'])]
    #[TestWith(['mAcArThUr', 'MacArthur'])]
    #[TestWith(['mCaRtHuR', 'McArthur'])]
    public static function scottishIrishPrefixes(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats Dutch name prefixes and variations.
     *
     * @throws ExpectationFailedException
     */
    // Van prefixes
    #[Test]
    #[TestWith(['van lier', 'van Lier'])]
    #[TestWith(['VAN LIER', 'van Lier'])]
    #[TestWith(['van der saar', 'van der Saar'])]
    #[TestWith(['VAN DER SAAR', 'van der Saar'])]
    #[TestWith(['van den berg', 'van den Berg'])]
    #[TestWith(['van de berg', 'van de Berg'])]
    #[TestWith(['van der berg', 'van der Berg'])]
    #[TestWith(['van den broek', 'van den Broek'])]
    #[TestWith(['van der waals', 'van der Waals'])]
    // De prefixes
    #[TestWith(['de jong', 'de Jong'])]
    #[TestWith(['DE JONG', 'de Jong'])]
    #[TestWith(['de wit', 'de Wit'])]
    #[TestWith(['de boer', 'de Boer'])]
    #[TestWith(['de vries', 'de Vries'])]
    // Den/ter/te prefixes: only 'den' is in the prefix list
    #[TestWith(['den uyl', 'den Uyl'])]
    #[TestWith(['ter haar', 'Ter Haar'])] // 'ter' not in prefix list, capitalises normally
    #[TestWith(['te kamp', 'Te Kamp'])] // 'te' not in prefix list, capitalises normally
    // Combined prefixes
    #[TestWith(['van der van der saar', 'van der van der Saar'])]
    #[TestWith(['de van der berg', 'de van der Berg'])]
    public static function dutchPrefixes(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats Spanish, Italian and Portuguese name prefixes.
     *
     * @throws ExpectationFailedException
     */
    // Spanish de/del: only 'de' is in the prefix list
    #[Test]
    #[TestWith(['de la hoya', 'de la Hoya'])]
    #[TestWith(['DE LA HOYA', 'de la Hoya'])]
    #[TestWith(['de la cruz', 'de la Cruz'])]
    #[TestWith(['del rio', 'Del Rio'])] // 'del' not in prefix list, capitalises normally
    #[TestWith(['de los santos', 'de Los Santos'])]
    #[TestWith(['de las torres', 'de Las Torres'])]
    // Italian di/da/della: none in prefix list, capitalise normally
    #[TestWith(['di caprio', 'Di Caprio'])]
    #[TestWith(['da silva', 'Da Silva'])]
    #[TestWith(['della croce', 'Della Croce'])]
    #[TestWith(['degli antoni', 'Degli Antoni'])]
    // Portuguese dos/das: none in prefix list, capitalise normally
    #[TestWith(['dos santos', 'Dos Santos'])]
    #[TestWith(['das neves', 'Das Neves'])]
    public static function ibericPrefixes(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats French name prefixes.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['le blanc', 'le Blanc'])]
    #[TestWith(['LE BLANC', 'le Blanc'])]
    #[TestWith(['la fontaine', 'la Fontaine'])]
    #[TestWith(['les bernard', 'Les Bernard'])] // 'les' not in handled prefix list, capitalises normally
    #[TestWith(['du pont', 'du Pont'])]
    #[TestWith(['des jardins', 'des Jardins'])]
    #[TestWith(['de la fontaine', 'de la Fontaine'])]
    public static function frenchPrefixes(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats German name prefixes.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['von neumann', 'von Neumann'])] // 'von' is in prefix list
    #[TestWith(['VON NEUMANN', 'von Neumann'])]
    #[TestWith(['zu guttenberg', 'Zu Guttenberg'])] // 'zu' not in prefix list, capitalises normally
    #[TestWith(['von und zu liechtenstein', 'von Und Zu Liechtenstein'])] // only 'von' is handled
    public static function germanPrefixes(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats names with apostrophes in various positions.
     *
     * @throws ExpectationFailedException
     */
    // Irish O' names
    #[Test]
    #[TestWith(["o'brien", "O'brien"])]
    #[TestWith(["O'BRIEN", "O'brien"])]
    #[TestWith(["o'connor", "O'connor"])]
    #[TestWith(["o'donnell", "O'donnell"])]
    #[TestWith(["o'hara", "O'hara"])]
    #[TestWith(["o'malley", "O'malley"])]
    #[TestWith(["o'neill", "O'neill"])]
    #[TestWith(["o'reilly", "O'reilly"])]
    #[TestWith(["o'sullivan", "O'sullivan"])]
    // French D' names
    #[TestWith(["d'artagnan", "D'artagnan"])]
    #[TestWith(["d'angelo", "D'angelo"])]
    // Italian names with apostrophes
    #[TestWith(["dell'arte", "Dell'arte"])]
    // Multiple apostrophes
    #[TestWith(["o'brien-o'connor", "O'brien-O'connor"])]
    // Apostrophes in middle
    #[TestWith(["jean-d'arc", "Jean-D'arc"])]
    public static function apostropheNames(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats hyphenated and compound names.
     *
     * @throws ExpectationFailedException
     */
    // Double-barrelled surnames
    #[Test]
    #[TestWith(['smith-jones', 'Smith-Jones'])]
    #[TestWith(['SMITH-JONES', 'Smith-Jones'])]
    #[TestWith(['taylor-brown', 'Taylor-Brown'])]
    #[TestWith(['wilson-davis', 'Wilson-Davis'])]
    // Triple names
    #[TestWith(['smith-jones-williams', 'Smith-Jones-Williams'])]
    #[TestWith(['van der saar-mcdonald', 'van der Saar-McDonald'])]
    // Mac/Mc in compound names
    #[TestWith(['macdonald-smith', 'MacDonald-Smith'])]
    #[TestWith(['smith-mcdonald', 'Smith-McDonald'])]
    #[TestWith(['macarthur-jones-brown', 'MacArthur-Jones-Brown'])]
    // Prefixes in compound names
    #[TestWith(['van lier-de jong', 'van Lier-de Jong'])]
    #[TestWith(['de la hoya-santos', 'de la Hoya-Santos'])]
    // Multiple hyphens and complex combinations
    #[TestWith(["van der saar-mcdonald-o'brien", "van der Saar-McDonald-O'brien"])]
    public static function hyphenatedNames(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats names with accented characters and international scripts.
     *
     * @throws ExpectationFailedException
     */
    // Spanish accents
    #[Test]
    #[TestWith(['garcía', 'Garcia'])]
    #[TestWith(['GARCÍA', 'Garcia'])]
    #[TestWith(['rodríguez', 'Rodriguez'])]
    #[TestWith(['martínez', 'Martinez'])]
    #[TestWith(['lópez', 'Lopez'])]
    #[TestWith(['pérez', 'Perez'])]
    #[TestWith(['sánchez', 'Sanchez'])]
    #[TestWith(['gómez', 'Gomez'])]
    // French accents
    #[TestWith(['françois', 'Francois'])]
    #[TestWith(['andré', 'Andre'])]
    #[TestWith(['rené', 'Rene'])]
    #[TestWith(['josé', 'Jose'])]
    // German umlauts
    #[TestWith(['müller', 'Muller'])]
    #[TestWith(['MÜLLER', 'Muller'])]
    #[TestWith(['björn', 'Bjorn'])]
    // Mixed accents in compound names
    #[TestWith(['garcía-müller', 'Garcia-Muller'])]
    #[TestWith(['françois-rodriguez', 'Francois-Rodriguez'])]
    // Prefixes with accents
    #[TestWith(['de la tòrré', 'de la Torre'])]
    #[TestWith(['josé maría', 'Jose Maria'])]
    public static function accentedNames(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Formats international names from various cultures.
     *
     * @throws ExpectationFailedException
     */
    // Eastern European
    #[Test]
    #[TestWith(['nowak', 'Nowak'])]
    #[TestWith(['kowalski', 'Kowalski'])]
    #[TestWith(['petrova', 'Petrova'])]
    // Asian names (romanised)
    #[TestWith(['zhang', 'Zhang'])]
    #[TestWith(['wang', 'Wang'])]
    #[TestWith(['li', 'Li'])]
    #[TestWith(['suzuki', 'Suzuki'])]
    #[TestWith(['tanaka', 'Tanaka'])]
    // Arabic names (romanised): bin capitalises like other words
    #[TestWith(['al-rashid', 'Al-Rashid'])]
    #[TestWith(['bin hamad', 'Bin Hamad'])]
    #[TestWith(['abdul rahman', 'Abdul Rahman'])]
    // Nordic names
    #[TestWith(['andersen', 'Andersen'])]
    #[TestWith(['larsson', 'Larsson'])]
    #[TestWith(['eriksson', 'Eriksson'])]
    // Mixed cultural compound names
    #[TestWith(['smith-tanaka', 'Smith-Tanaka'])]
    #[TestWith(['garcia-andersen', 'Garcia-Andersen'])]
    public static function internationalNames(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Returns null for null input.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function nullInput(): void
    {
        self::assertNull(StringManipulation::nameFix(lastName: null));
    }
}
