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
 * Tests for StringManipulation::nameFix().
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class NameFixTest extends TestCase
{
    /**
     * Standardises basic and advanced surnames.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['de la hoya', 'de la Hoya'])]
    #[TestWith(['de la tòrré', 'de la Torre'])]
    #[TestWith(['donald', 'Donald'])]
    #[TestWith(['johnson', 'Johnson'])]
    #[TestWith(['macarthur', 'MacArthur'])]
    #[TestWith(['   macdonald   ', 'MacDonald'])]
    #[TestWith(['macdonald-smith-jones', 'MacDonald-Smith-Jones'])]
    #[TestWith(['mACdonald-sMith-jOnes', 'MacDonald-Smith-Jones'])]
    #[TestWith(['MacDonald-sMith-jOnes', 'MacDonald-Smith-Jones'])]
    #[TestWith(['macIntosh', 'MacIntosh'])]
    #[TestWith(['mac jones', 'Mac Jones'])]
    #[TestWith(['macjones', 'MacJones'])]
    #[TestWith(['mcdonald', 'McDonald'])]
    #[TestWith(['MCDONALD', 'McDonald'])]
    #[TestWith([' mcDonald ', 'McDonald'])]
    #[TestWith(['Mc donald', 'Mc Donald'])]
    #[TestWith(['mcdónald', 'McDonald'])]
    #[TestWith(['o’reilly', "O'reilly"])]
    #[TestWith(['van der saar', 'van der Saar'])]
    #[TestWith(['VAN LIER', 'van Lier'])]
    #[TestWith(['À Macdonald È', 'A MacDonald E'])]
    // Negative test: special characters pass through unchanged.
    #[TestWith(['!@#$%', '!@#$%'])]
    // Numeric input passes through unchanged.
    #[TestWith(['12345', '12345'])]
    public static function nameFix(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Returns null for null input.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function nameFixNullInput(): void
    {
        self::assertNull(StringManipulation::nameFix(lastName: null));
    }

    /**
     * Handles an empty string correctly.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function nameFixEmptyString(): void
    {
        self::assertSame('', StringManipulation::nameFix(''));
    }

    /**
     * Applies the mc fix only when 'mc' is followed directly by a letter.
     *
     * Line 144 mutation: BooleanAndToBooleanOr. Both conditions must be true: contains 'mc' AND regex matches 'mc'
     * without space.
     *
     * @throws ExpectationFailedException
     */
    // Contains 'mc' but WITH space after it - should NOT trigger mcFix
    #[Test]
    #[TestWith(['mc donald', 'Mc Donald'])]
    // Contains 'mc' AND WITHOUT space after it - should trigger mcFix
    #[TestWith(['mcdonald', 'McDonald'])]
    // Does NOT contain 'mc' at all - should not trigger mcFix
    #[TestWith(['donald', 'Donald'])]
    // 'mc' after a letter is not a prefix, so it must not be split off (kills UnwrapArrayFilter)
    #[TestWith(['amcx', 'Amcx'])]
    public static function nameFixMcPrefixEdgeCases(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Applies the mac fix only when 'mac' is followed directly by a letter.
     *
     * Line 151 mutation: BooleanAndToBooleanOr. Both conditions must be true: contains 'mac' AND regex matches 'mac'
     * without space.
     *
     * @throws ExpectationFailedException
     */
    // Contains 'mac' but WITH space after it - should NOT trigger macFix
    #[Test]
    #[TestWith(['mac donald', 'Mac Donald'])]
    // Contains 'mac' AND WITHOUT space after it - should trigger macFix
    #[TestWith(['macdonald', 'MacDonald'])]
    // Does NOT contain 'mac' at all - should not trigger macFix
    #[TestWith(['donald', 'Donald'])]
    public static function macPrefixNeedsAdjacentLetter(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Lowercases name particles such as van, von, der, de and la.
     *
     * Line 162 mutation: DecrementInteger. The regex callback must use $matches[1] (captured group), not $matches[0]
     * (full match): the pattern captures the prefix in group 1, and only that group is lowercased.
     *
     * @throws ExpectationFailedException
     */
    // Test van prefix
    #[Test]
    #[TestWith(['VAN LIER', 'van Lier'])]
    #[TestWith(['Van Lier', 'van Lier'])]
    // Test von prefix
    #[TestWith(['VON SMITH', 'von Smith'])]
    // Test multiple prefixes
    #[TestWith(['Van Der Saar', 'van der Saar'])]
    #[TestWith(['De La Hoya', 'de la Hoya'])]
    public static function nameFixNamePrefixes(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Applies the mc and mac fix only when no letter comes before the prefix. A letter outside
     * the accent mappings, such as Greek alpha, blocks the fix. A digit does not block it.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['αmcdonald', 'αmcdonald'])]
    #[TestWith(['ωmacarthur', 'ωmacarthur'])]
    #[TestWith(['Ölmcx', 'Olmcx'])]
    #[TestWith(['1mcdonald', '1McDonald'])]
    #[TestWith(['1macarthur', '1MacArthur'])]
    #[TestWith(['x-mcdonald', 'X-McDonald'])]
    #[TestWith(['o mcdonald', 'O McDonald'])]
    // "z" ends a range of letters in the \p{L} table, so it pins the range end.
    #[TestWith(['zmcdonald', 'Zmcdonald'])]
    public static function nameFixCharacterBeforePrefix(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Handles whitespace, case and byte input: tabs are trimmed, space runs shrink, particles
     * after a hyphen stay lowercase, an apostrophe does not start a word, both prefixes can occur
     * in one name, and invalid UTF-8 blocks the prefix fix.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(["\tmcdonald\t", 'McDonald'])]
    #[TestWith(['van  der   berg', 'van der Berg'])]
    #[TestWith(['MCDONALD-VAN DER BERG', 'McDonald-van der Berg'])]
    #[TestWith(["o'neill", "O'neill"])]
    #[TestWith(['de-la-cruz', 'de-la-Cruz'])]
    #[TestWith(['mcmac', 'McMac'])]
    #[TestWith(['macmc', 'MacMc'])]
    #[TestWith(['le du', 'le du'])]
    #[TestWith(['  ', ''])]
    #[TestWith(["\xFFmcdonald", "\xFFmcdonald"])]
    public static function nameFixWhitespaceCaseAndBytes(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }

    /**
     * Fixes only the prefixes themselves: an "mc" inside a word stays as it is, a prefix at the end
     * or before a particle is still capitalised, and a run of prefixes counts as one prefix after
     * another.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['mcdonald-jmcx', 'McDonald-Jmcx'])]
    #[TestWith(['jmc', 'Jmc'])]
    #[TestWith(['1mc', '1Mc'])]
    #[TestWith(['mc', 'Mc'])]
    #[TestWith(['mcvan', 'McVan'])]
    #[TestWith(["o'mcdonald", "O'McDonald"])]
    #[TestWith(['mca', 'McA'])]
    #[TestWith(['macy', 'MacY'])]
    #[TestWith(['mcmcdonald', 'McMcDonald'])]
    #[TestWith(['x-macmc', 'X-MacMc'])]
    #[TestWith(['macmac donald', 'MacMac Donald'])]
    public static function nameFixPrefixPositions(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::nameFix($input));
    }
}
