<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Benchmark;

use MarjovanLier\StringManipulation\StringManipulation;

use function array_fill;
use function microtime;
use function number_format;
use function sprintf;
use function strlen;

/**
 * Performance benchmark for nameFix().
 *
 * Run with: composer benchmark name-fix
 * In Docker: docker-compose run --rm tests composer benchmark name-fix
 *
 * @internal
 */
final readonly class NameFixBenchmark
{
    /**
     * Untimed calls per name before measurement starts
     */
    private const int WARMUP = 100;

    /**
     * Timed calls per name
     */
    private const int ITERATIONS = 30_000;

    /**
     * Test names with various complexities requiring different transformations
     */
    private const array TEST_NAMES = [
        'mcdonald',
        'macarthur',
        'van der waals',
        "o'sullivan-smith",
        'de la tòrré',
        'VAN LIER-MCDONALD',
        'COMPLEX_NAME{with}@special:chars_AND_accents_like_café_Münchën-mac jones',
    ];

    /**
     * Closing notes on how nameFix() was optimised
     */
    private const string OPTIMISATION_NOTES = "Optimization Details:\n"
        . "====================\n"
        . "- Consolidated multiple regex operations into fewer passes\n"
        . "- Reduced string traversals with combined prefix handling\n"
        . "- Maintains exact same behavior as original\n";

    /**
     * Run the benchmark and return the complete report text.
     *
     * @return non-falsy-string
     */
    public static function run(): string
    {
        $report = "nameFix() Performance Benchmark\n";
        $report .= "===============================\n\n";

        foreach (self::TEST_NAMES as $position => $name) {
            $report .= self::benchmarkName($position + 1, $name);
        }

        return $report . self::OPTIMISATION_NOTES;
    }

    /**
     * Time nameFix() on one name and return its report section.
     *
     * @return non-falsy-string
     */
    private static function benchmarkName(int $index, string $name): string
    {
        $length = strlen($name);
        $report = sprintf("Test Name %d (Length: %d chars):\n", $index, $length);
        $report .= "Input:  '{$name}'\n";

        // The checksum keeps every warm-up result in use, so no call is a discarded pure call. The
        // last warm-up call also defines $result, because PHPStan's strict rules do not trust a
        // foreach body to run.
        $checksum = 0;
        foreach (array_fill(0, self::WARMUP - 1, $name) as $input) {
            $checksum += strlen(StringManipulation::nameFix($input) ?? '');
        }

        $result = StringManipulation::nameFix($name);
        $checksum += strlen($result ?? '');

        // Build the input list before the clock starts, so the timing covers only the calls.
        $inputs = array_fill(0, self::ITERATIONS, $name);
        $start = microtime(as_float: true);
        foreach ($inputs as $input) {
            $result = StringManipulation::nameFix($input);
        }

        $duration = microtime(as_float: true) - $start;
        $checksum += strlen($result ?? '');

        $opsPerSecond = (float) self::ITERATIONS / $duration;
        $usPerOp = ($duration * 1_000_000.0) / (float) self::ITERATIONS;

        $report .= "Output: '{$result}'\n";
        $report .= 'Duration: ' . number_format($duration, decimals: 4) . " seconds\n";
        $report .= 'Operations/second: ' . number_format($opsPerSecond, decimals: 0) . "\n";
        $report .= 'Microseconds/operation: ' . number_format($usPerOp, decimals: 2) . "\n";

        return $report . "Output checksum: {$checksum} chars\n\n";
    }
}
