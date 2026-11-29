<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function str_repeat;

/**
 * Integration tests for both critical bug fixes working together.
 *
 * Tests that both the uppercase accent mapping fix and array validation fix
 * work correctly in combination. Uses pre-computed constants, no cache reset needed.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class CriticalBugFixIntegrationTest extends TestCase
{
    /**
     * Test that both fixes work together correctly.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function bothFixesIntegrationHappyFlow(): void
    {
        // Test the specific case mentioned in the bug report
        $result = StringManipulation::searchWords('À');
        self::assertSame('a', $result, "The critical bug case: searchWords('À') must return 'a', not 'A'");

        // Test multiple uppercase accented characters
        $result = StringManipulation::searchWords('ÀÁÇ');
        self::assertSame('aac', $result, 'Multiple uppercase accents should all be lowercase');

        // Test that removeAccents preserves case but uses proper arrays
        $result = StringManipulation::removeAccents('ÀÁÇ');
        self::assertSame('AAC', $result, 'removeAccents should preserve uppercase');

        // Test mixed sentence with various accent types
        $result = StringManipulation::searchWords('Café À la CARTE');
        self::assertSame('cafe a la carte', $result, 'Mixed case sentence should be all lowercase');
    }

    /**
     * Test error conditions with both fixes in place.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function bothFixesIntegrationNegativeFlow(): void
    {
        // Test with problematic inputs that previously could cause issues
        $problematicInputs = [
            'À' . str_repeat('x', times: 1000),  // Uppercase accent + long string
            str_repeat('ÀÁÇ', times: 500),       // Many uppercase accents
            "À\x00\x01\x02Ç",  // Uppercase accents with binary data
        ];

        $searched = [];
        $results = [];
        foreach ($problematicInputs as $problematicInput) {
            // Both methods should handle these gracefully
            $searched[] = StringManipulation::searchWords($problematicInput);
            $results[] = StringManipulation::removeAccents($problematicInput);
        }

        // searchWords lowercases the same normalised result
        self::assertSame(
            [
                'a' . str_repeat('x', times: 1000),
                str_repeat('aac', times: 500),
                "a\x00\x01\x02c",
            ],
            $searched,
        );

        // Every problematic input must be handled and yield its normalised result
        self::assertSame(
            [
                'A' . str_repeat('x', times: 1000),
                str_repeat('AAC', times: 500),
                "A\x00\x01\x02C",
            ],
            $results,
        );
    }
}
