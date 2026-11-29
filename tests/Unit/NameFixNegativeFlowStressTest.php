<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function microtime;
use function str_repeat;
use function strlen;
use function strtolower;
use function ucfirst;

/**
 * Negative flow tests for StringManipulation::nameFix() with long, generated inputs.
 *
 * These inputs need a function call to build, so they cannot sit in TestWith attributes.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class NameFixNegativeFlowStressTest extends TestCase
{
    /**
     * Test very long boundary, security and whitespace inputs.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function longInputs(): void
    {
        $longCases = [
            // Maximum reasonable name length stress test
            [str_repeat('a', times: 1000), ucfirst(str_repeat('a', times: 1000))],
            [str_repeat('mac', times: 100), str_repeat('Mac', times: 100)],
            // Memory boundary - very long with processing
            ['mac' . str_repeat('donald-mac', times: 50) . 'donald', 'Mac' . str_repeat('Donald-Mac', times: 50) . 'Donald'],
            // Buffer overflow patterns: should not crash
            [str_repeat('A', times: 10_000), ucfirst(strtolower(str_repeat('A', times: 10_000)))],
            // Extreme spacing
            [str_repeat(' ', times: 1000), ''],
            ['a' . str_repeat(' ', times: 1000) . 'b', 'A B'],
        ];

        foreach ($longCases as [$input, $expected]) {
            self::assertSame($expected, StringManipulation::nameFix($input));
        }
    }

    /**
     * Test inputs that stress regex patterns.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function regexStressPatterns(): void
    {
        $regexStressCases = [
            // Catastrophic backtracking patterns
            str_repeat('a', times: 1000) . 'b',
            // Prefix repetition stress
            str_repeat('mac', times: 200),
            str_repeat('van der ', times: 100) . 'name',
            // Complex nested patterns
            'van-der-van-der-van-der-smith',
            'mac-mc-mac-mc-donald',
            // Alternating case stress
            str_repeat('aB', times: 500),
            // Unicode regex stress
            str_repeat('café', times: 100),
        ];

        foreach ($regexStressCases as $regexStressCase) {
            $startTime = microtime(as_float: true);
            $result = StringManipulation::nameFix($regexStressCase);
            $duration = microtime(as_float: true) - $startTime;

            // Should complete within reasonable time (1 second)
            self::assertLessThan(1.0, $duration);
            self::assertIsString($result);
        }
    }

    /**
     * Test performance degradation scenarios.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function performanceDegradation(): void
    {
        $performanceCases = [
            // Regex backtracking potential
            str_repeat('(', times: 1000) . 'name' . str_repeat(')', times: 1000),
            str_repeat('[', times: 500) . 'test' . str_repeat(']', times: 500),
            // Long prefix chains
            str_repeat('van der ', times: 200) . 'surname',
            str_repeat('mac', times: 300) . 'surname',
            // Complex character combinations
            str_repeat('àáâãäåæçèéêëìíîï', times: 100),
            str_repeat('ÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏ', times: 100),
        ];

        foreach ($performanceCases as $performanceCase) {
            $startTime = microtime(as_float: true);
            $result = StringManipulation::nameFix($performanceCase);
            $duration = microtime(as_float: true) - $startTime;
            $length = strlen($performanceCase);

            // Should complete within 2 seconds even for extreme cases
            self::assertLessThan(2.0, $duration);
            self::assertIsString($result);
            // Result should not be excessively longer than input
            self::assertLessThanOrEqual($length * 2, strlen($result));
        }
    }
}
