<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Benchmark;

use MarjovanLier\StringManipulation\StringManipulation;

use function array_fill;
use function ceil;
use function max;
use function microtime;
use function number_format;
use function sprintf;
use function str_repeat;
use function strlen;
use function substr;

/**
 * O(n) complexity verification for removeAccents().
 *
 * Run with: composer benchmark remove-accents-complexity
 * In Docker: docker-compose run --rm tests composer benchmark remove-accents-complexity
 *
 * @internal
 */
final readonly class RemoveAccentsComplexityBenchmark
{
    /**
     * Timed calls per input length
     */
    private const int ITERATIONS = 10_000;

    /**
     * Untimed calls per input length before measurement starts
     */
    private const int WARMUP = 100;

    /**
     * Input sizes to test
     */
    private const array LENGTHS = [100, 500, 1000, 2000, 5000];

    /**
     * Base string with accented characters
     */
    private const string BASE = 'Àáâãäåæçèéêëìíîïð';

    /**
     * Closing notes on how to read the complexity ratios
     */
    private const string INTERPRETATION = "\nInterpretation:\n"
        . "- If complexity is O(n), time should scale linearly with input size\n"
        . "- Actual ratio should be close to expected ratio\n"
        . "- Significant deviation indicates non-linear complexity\n"
        . "\nOptimization: strtr() provides O(1) character lookup vs O(k) linear search\n";

    /**
     * Run the complexity check and return the complete report text.
     *
     * @return non-falsy-string
     */
    public static function run(): string
    {
        $report = "O(n) Complexity Verification for removeAccents()\n";
        $report .= "================================================\n\n";

        $report .= 'Testing with ' . self::ITERATIONS . " iterations each:\n\n";
        $report .= "Length\t\tTime (ms)\tOps/sec\t\tµs/op\t\tComplexity Ratio\n";
        $report .= "------\t\t---------\t-------\t\t-----\t\t----------------\n";

        $previousTime = null;
        $previousLength = null;
        $checksum = 0;

        foreach (self::LENGTHS as $length) {
            $testString = self::makeString($length);

            // Consume every result so the pure calls cannot be optimised away. The last warm-up
            // call also defines $result, because PHPStan's strict rules do not trust a foreach body to run.
            foreach (array_fill(0, self::WARMUP - 1, $testString) as $warmInput) {
                $checksum += strlen(StringManipulation::removeAccents($warmInput));
            }

            $result = StringManipulation::removeAccents($testString);
            $checksum += strlen($result);

            // Build the input list before the clock starts, so the timing covers only the calls.
            $inputs = array_fill(0, self::ITERATIONS, $testString);
            $start = microtime(as_float: true);
            foreach ($inputs as $timedInput) {
                $result = StringManipulation::removeAccents($timedInput);
            }

            $duration = microtime(as_float: true) - $start;
            $checksum += strlen($result);

            $durationMs = $duration * 1000.0;
            $opsPerSec = (float) self::ITERATIONS / $duration;
            $usPerOp = ($duration * 1_000_000.0) / (float) self::ITERATIONS;

            $complexityRatio = 'baseline';
            if ($previousTime !== null && $previousLength !== null) {
                $expected = $length / $previousLength;
                $actual = $durationMs / $previousTime;
                $complexityRatio = sprintf('%.2fx (expected: %.2fx)', $actual, $expected);
            }

            $report .= sprintf(
                "%d\t\t%.2f\t\t%s\t%.2f\t\t%s\n",
                $length,
                $durationMs,
                number_format($opsPerSec, decimals: 0),
                $usPerOp,
                $complexityRatio,
            );

            $previousTime = $durationMs;
            $previousLength = $length;
        }

        $report .= "\nChecksum (prevents dead-code elimination): {$checksum}\n";

        return $report . self::INTERPRETATION;
    }

    /**
     * Build a test string of a given length by repeating the base sequence.
     *
     * @psalm-pure
     */
    private static function makeString(int $length): string
    {
        $string = str_repeat(self::BASE, max(0, (int) ceil($length / strlen(self::BASE))));

        return substr($string, offset: 0, length: $length);
    }
}
