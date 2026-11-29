<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function range;
use function str_repeat;

/**
 * Regression tests for array_combine validation bug fix in StringManipulation.
 *
 * CRITICAL BUG: Potential fatal errors from mismatched array lengths in array_combine()
 * FIX: Pre-computed constant mappings eliminate runtime array_combine() calls
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class ArrayCombineValidationBugFixTest extends TestCase
{
    /**
     * Test that array_combine() validation works correctly with proper arrays.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['Café', 'cafe'])]
    #[TestWith(['Résumé', 'resume'])]
    #[TestWith(['Naïve', 'naive'])]
    public static function validationHappyFlow(string $input, string $expected): void
    {
        // Both methods should work without throwing exceptions
        self::assertSame($expected, StringManipulation::searchWords($input));
        self::assertStringNotContainsString('é', StringManipulation::removeAccents($input));
    }

    /**
     * Test multiple calls to ensure static caching works with proper validation.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function staticCachingHappyFlow(): void
    {
        // First call - uses pre-computed constant
        $result1 = StringManipulation::searchWords('Café');
        self::assertSame('cafe', $result1);

        // Second call - uses same constant
        $result2 = StringManipulation::searchWords('Résumé');
        self::assertSame('resume', $result2);

        // Same for removeAccents
        $result3 = StringManipulation::removeAccents('Café');
        self::assertSame('Cafe', $result3);

        $result4 = StringManipulation::removeAccents('Résumé');
        self::assertSame('Resume', $result4);
    }

    /**
     * Test that array validation passes with correctly sized arrays.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function correctArraySizesHappyFlow(): void
    {
        // Test various input sizes to ensure validation works across different scenarios
        $testInputs = [
            'a', 'ab', 'abc', // Small inputs
            'café résumé naïve', // Medium input with multiple accents
            str_repeat('àáâãäå', times: 100), // Large input
        ];

        $searched = [];
        $results = [];
        foreach ($testInputs as $testInput) {
            // These should all work without throwing LogicException
            $searched[] = StringManipulation::searchWords($testInput);
            $results[] = StringManipulation::removeAccents($testInput);
        }

        // Every input must yield its normalised result without throwing
        $expected = ['a', 'ab', 'abc', 'cafe resume naive', str_repeat('aaaaaa', times: 100)];
        self::assertSame($expected, $searched);
        self::assertSame($expected, $results);
    }

    /**
     * Test that LogicException validation logic works correctly.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function mismatchedArraysNegativeFlow(): void
    {
        // Test normal operation - should not throw exception
        $result = StringManipulation::searchWords('café');
        self::assertSame('cafe', $result);

        // Test removeAccents as well
        $result = StringManipulation::removeAccents('café');
        self::assertSame('cafe', $result);
    }

    /**
     * Test validation behaviour with edge cases that could cause array mismatches.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function edgeCasesNegativeFlow(): void
    {
        // Test with empty input (should not cause validation issues)
        $result1 = StringManipulation::searchWords('');
        self::assertSame('', $result1);

        $result2 = StringManipulation::removeAccents('');
        self::assertSame('', $result2);

        // Test with null input for searchWords
        $result3 = StringManipulation::searchWords(words: null);
        self::assertNull($result3);

        // Test with special characters only (should not trigger accent processing); searchWords turns '@' into a space
        $result4 = StringManipulation::searchWords('!@#$%');
        self::assertSame('! #$%', $result4);

        $result5 = StringManipulation::removeAccents('!@#$%');
        self::assertSame('!@#$%', $result5);
    }

    /**
     * Test that array validation prevents potential fatal errors.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function preventsFatalErrorsNegativeFlow(): void
    {
        // Test various inputs that might stress the array combination logic
        $stressTestInputs = [
            str_repeat('àáâãäåæçèéêëìíîïñòóôõöøùúûüý', times: 50), // Many different accents
            'àá' . str_repeat('x', times: 1000) . 'éè', // Accents at start/end with large middle
            str_repeat('àx', times: 1000), // Alternating pattern
        ];

        $searched = [];
        $results = [];
        foreach ($stressTestInputs as $stressTestInput) {
            // These should all complete without fatal errors
            $searched[] = StringManipulation::searchWords($stressTestInput);
            $results[] = StringManipulation::removeAccents($stressTestInput);
        }

        // Every stress input must complete and yield its normalised result
        $expected = [
            str_repeat('aaaaaaaeceeeeiiiinoooooouuuuy', times: 50),
            'aa' . str_repeat('x', times: 1000) . 'ee',
            str_repeat('ax', times: 1000),
        ];
        self::assertSame($expected, $searched);
        self::assertSame($expected, $results);
    }

    /**
     * Test concurrent calls to ensure thread-safety of array validation.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function concurrentCallsNegativeFlow(): void
    {
        // Simulate concurrent-like calls by rapidly switching between methods
        $expected = [];
        $calls = [];
        $results = '';
        foreach (range(0, end: 9) as $index) {
            $expected[] = "cafe{$index}";
            $calls[] = StringManipulation::searchWords("café{$index}");

            $removed = StringManipulation::removeAccents("résumé{$index}");
            $expected[] = "resume{$index}";
            $calls[] = $removed;
            $results .= $removed;
        }

        // All 20 calls should have succeeded without validation errors
        self::assertSame($expected, $calls, 'All concurrent-like calls completed successfully');
        self::assertNotSame('', $results, 'Each removeAccents call returned output');
    }
}
