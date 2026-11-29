<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function microtime;
use function str_repeat;
use function strlen;

/**
 * Edge cases for StringManipulation::nameFix() prefix detection and combined edge conditions.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class NameFixEdgeCasesPrefixTest extends TestCase
{
    /**
     * Handles prefix collisions and ambiguity.
     *
     * @throws ExpectationFailedException
     */
    // Mac vs Machine/Mackenzie disambiguation (current implementation triggers Mac for all)
    #[Test]
    #[TestWith(['machine', 'MacHine'])] // Current implementation triggers Mac prefix
    #[TestWith(['macaw', 'MacAw'])] // Current implementation triggers Mac prefix
    #[TestWith(['mace', 'MacE'])] // Current implementation triggers Mac prefix
    #[TestWith(['mackenzie', 'MacKenzie'])] // Should trigger Mac prefix
    #[TestWith(['macadamia', 'MacAdamia'])] // Should trigger Mac prefix
    // Mc vs McDonald disambiguation
    #[TestWith(['mcdonalds', 'McDonalds'])] // Should trigger Mc prefix
    #[TestWith(['mcdonnell', 'McDonnell'])] // Should trigger Mc prefix
    #[TestWith(['mccarthy', 'McCarthy'])] // Should trigger Mc prefix
    // Van vs other words starting with Van
    #[TestWith(['vancouver', 'Vancouver'])] // Should NOT trigger van prefix (single word)
    #[TestWith(['vanilla', 'Vanilla'])] // Should NOT trigger van prefix
    #[TestWith(['vandal', 'Vandal'])] // Should NOT trigger van prefix
    #[TestWith(['van morrison', 'van Morrison'])] // Should trigger van prefix (two words)
    #[TestWith(['van halen', 'van Halen'])] // Should trigger van prefix
    // De vs other words
    #[TestWith(['design', 'Design'])] // Should NOT trigger de prefix
    #[TestWith(['development', 'Development'])] // Should NOT trigger de prefix
    #[TestWith(['de facto', 'de Facto'])] // Should trigger de prefix (two words)
    #[TestWith(['de niro', 'de Niro'])] // Should trigger de prefix
    // Multiple prefix words in sequence
    #[TestWith(['van de van der berg', 'van de van der Berg'])]
    #[TestWith(['de la de los santos', 'de la de Los Santos'])]
    public static function prefixCollisions(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles boundary conditions for prefix detection.
     *
     * @throws ExpectationFailedException
     */
    // Exact minimum lengths
    #[Test]
    #[TestWith(['mac a', 'Mac A'])] // Minimum Mac + single char
    #[TestWith(['mc a', 'Mc A'])] // Minimum Mc + single char
    #[TestWith(['van a', 'van A'])] // Minimum van + single char
    #[TestWith(['de a', 'de A'])] // Minimum de + single char
    // Prefix at end of string (single words, so van/de not lowercased)
    #[TestWith(['name mac', 'Name Mac'])] // Mac at end, no following name
    #[TestWith(['name mc', 'Name Mc'])] // Mc at end
    #[TestWith(['name van', 'Name van'])] // van at end - lowercased by prefix rule
    #[TestWith(['name de', 'Name de'])] // de at end - lowercased by prefix rule
    // Prefix with numbers
    #[TestWith(['mac123', 'Mac123'])] // Mac followed by numbers
    #[TestWith(['mc456', 'Mc456'])] // Mc followed by numbers
    #[TestWith(['van789', 'Van789'])] // van followed by numbers (single word)
    #[TestWith(['van 789', 'van 789'])] // van followed by numbers (two parts)
    // Case sensitivity boundaries
    #[TestWith(['MAC donald', 'Mac Donald'])] // ALL CAPS prefix
    #[TestWith(['MC donald', 'Mc Donald'])]
    #[TestWith(['VAN der saar', 'van der Saar'])]
    #[TestWith(['DE la hoya', 'de la Hoya'])]
    // Prefix embedded in larger words
    #[TestWith(['macaroni', 'MacAroni'])] // Current implementation triggers Mac
    #[TestWith(['vacuum', 'Vacuum'])] // Contains 'c' after 'a', should not trigger
    #[TestWith(['rude', 'Rude'])] // Contains 'de', should not trigger
    public static function prefixBoundaries(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles interaction between multiple edge conditions.
     *
     * @throws ExpectationFailedException
     */
    // Unicode + prefix + punctuation
    #[Test]
    #[TestWith(["mác dónald-o'brien", "Mac Donald-O'brien"])]
    #[TestWith(['vân dẻr śãar', 'van Dẻr Saar'])] // Some accent characters not fully converted
    // Long prefix chains with unicode
    #[TestWith(['vañ dér vån dëns çafé', 'van der van Dens Cafe'])]
    // Numbers + prefixes + symbols
    #[TestWith(['mac123-donald&sons', 'Mac123-Donald&sons'])]
    #[TestWith(['van2der3saar', 'Van2der3saar'])]
    // Multiple apostrophes + prefixes
    #[TestWith(["o'brien-d'arcy-macdonald", "O'brien-D'arcy-MacDonald"])]
    #[TestWith(["d'angelo-o'sullivan-van der berg", "D'angelo-O'sullivan-van der Berg"])]
    // Extreme mixed case + prefixes
    #[TestWith(['mAcDoNaLd-vAn DeR sAaR', 'MacDonald-van der Saar'])]
    #[TestWith(["O'bRiEn-De La HoYa", "O'brien-de la Hoya"])]
    // Unicode spaces + prefixes + case
    #[TestWith(['VAN\\u00A0DER\\u00A0SAAR-MCDONALD', 'van\\u00a0der\\u00a0saar-McDonald'])]
    #[TestWith(["DE\\u2002LA\\u2002HOYA-O'BRIEN", "de\\u2002la\\u2002hoya-O'brien"])]
    public static function multipleEdgeConditions(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles historically problematic patterns.
     *
     * @throws ExpectationFailedException
     */
    // Common real-world issues
    #[Test]
    #[TestWith(["mcdonald's restaurant", "McDonald's Restaurant"])] // Possessive handling (no extra capitalisation)
    #[TestWith(["o'reilly publishing", "O'reilly Publishing"])] // Company names
    #[TestWith(['van der waals equation', 'van der Waals Equation'])] // Scientific terms
    // Mixed language business names
    #[TestWith(['café rené', 'Cafe Rene'])]
    #[TestWith(['chez françois', 'Chez Francois'])]
    #[TestWith(['casa de la cultura', 'Casa de la Cultura'])]
    // Academic and professional titles
    #[TestWith(['prof. van der berg', 'Prof van der Berg'])]
    #[TestWith(["dr. o'malley", "Dr O'malley"])]
    #[TestWith(['sir macdonald', 'Sir MacDonald'])]
    // Geographic names
    #[TestWith(['new amsterdam', 'New Amsterdam'])]
    #[TestWith(['san francisco', 'San Francisco'])]
    #[TestWith(['las vegas', 'Las Vegas'])]
    #[TestWith(['los angeles', 'Los Angeles'])]
    // Names that often cause confusion
    #[TestWith(['macbeth', 'MacBeth'])] // Shakespeare character
    #[TestWith(['machete', 'MacHete'])] // Current implementation triggers Mac
    #[TestWith(['vacuum', 'Vacuum'])] // Contains 'ac' but not Mac
    #[TestWith(['mcintosh', 'McIntosh'])] // Apple variety
    public static function historicalProblems(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Processes long combined edge-case inputs quickly and returns a non-empty string.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function performanceWithEdgeCases(): void
    {
        $complexCases = [
            // Deep nesting with unicode
            str_repeat('van der ', times: 50) . 'ñáme',
            str_repeat('mac', times: 100) . 'dónald',
            str_repeat("o'brien-", times: 20) . 'smith',

            // Mixed everything
            'VAN DER ' . str_repeat('CAFÉ-', times: 30) . "MÜLLER-O'BRIEN",
        ];

        foreach ($complexCases as $complexCase) {
            $startTime = microtime(as_float: true);
            $result = StringManipulation::nameFix($complexCase);
            $duration = microtime(as_float: true) - $startTime;

            // Should complete quickly even for complex edge cases
            self::assertLessThan(0.5, $duration);
            // Result should be a string
            self::assertIsString($result);
            // Result should not be empty for non-empty input
            self::assertGreaterThan(0, strlen($result));
        }
    }
}
