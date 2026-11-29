<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\AccentNormalization;
use MarjovanLier\StringManipulation\StringManipulation;
use MarjovanLier\StringManipulation\UnicodeMappings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function array_map;
use function constant;

/**
 * Tests every entry of the mapping tables through the public methods.
 *
 * Mutation testing cannot change a constant, as it has no executable line, so these tests pin
 * the tables instead. Their golden file holds the result of every entry, and GoldenFileTest
 * replays it, so a changed or removed entry fails there.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class MappingTablesTest extends TestCase
{
    /**
     * Normalises each character of the search mapping between two plain letters.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function searchMappingNormalisesEachCharacter(): void
    {
        foreach (self::table(AccentNormalization::class, 'SEARCH_WORDS_MAPPING') as $character => $replacement) {
            self::assertSame("a{$replacement}b", StringManipulation::searchWords("a{$character}b"));
        }
    }

    /**
     * Replaces each character of the accent mapping between two plain letters.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function accentMappingReplacesEachCharacter(): void
    {
        foreach (self::table(AccentNormalization::class, 'ACCENT_MAPPING') as $character => $replacement) {
            self::assertSame("a{$replacement}b", StringManipulation::removeAccents("a{$character}b"));
        }
    }

    /**
     * Converts each escape of the UTF-8 mapping.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function utf8MappingConvertsEachEscape(): void
    {
        foreach (self::table(UnicodeMappings::class, 'UTF8_ANSI2') as $escape => $character) {
            self::assertSame($character, StringManipulation::utf8Ansi((string) $escape));
        }
    }

    /**
     * Reads one mapping table. The tables are @internal to the library, so the test reads them
     * with constant(), only to list the entries; the golden file holds the expected results.
     *
     * @param class-string $class
     *
     * @return array<array-key, string>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function table(string $class, string $constant): array
    {
        return self::strings(constant("{$class}::{$constant}"));
    }

    /**
     * Narrows a table to a map of strings.
     *
     * @return array<array-key, string>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function strings(mixed $value): array
    {
        self::assertIsArray($value);

        return array_map(self::text(...), $value);
    }

    /**
     * Narrows a table value to a string.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function text(mixed $value): string
    {
        self::assertIsString($value);

        return $value;
    }
}
