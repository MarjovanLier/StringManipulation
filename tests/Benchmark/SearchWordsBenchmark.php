<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Benchmark;

use MarjovanLier\StringManipulation\StringManipulation;

use function array_fill;
use function microtime;
use function number_format;
use function sprintf;
use function str_repeat;
use function str_replace;
use function strlen;
use function substr;
use function ucwords;

/**
 * Performance benchmark for searchWords().
 *
 * Run with: composer benchmark search-words
 * In Docker: docker-compose run --rm tests composer benchmark search-words
 *
 * @internal
 */
final readonly class SearchWordsBenchmark
{
    /**
     * Untimed calls per string before measurement starts
     */
    private const int WARMUP = 100;

    /**
     * Timed calls per string
     */
    private const int ITERATIONS = 20_000;

    /**
     * Test strings with various complexities
     */
    private const array TEST_STRINGS = [
        'simple' => 'Simple Test String',
        'complex' => 'Complex_String{with}(special)@chars:and/accents_like_café_Münchën',
        'long' => '',
        'very_long' => '',
    ];

    /**
     * Closing notes on how searchWords() was optimised
     */
    private const string OPTIMISATION_NOTES = "Optimization Details:\n"
        . "====================\n"
        . "- Single-pass searchWords() using combined character mapping\n"
        . "- Replaced multi-pass transformations with consolidated logic\n"
        . "- Maintains exact same output as original implementation\n";

    /**
     * Run the benchmark and return the complete report text.
     *
     * @return non-falsy-string
     */
    public static function run(): string
    {
        $report = "searchWords() Performance Benchmark\n";
        $report .= "==================================\n\n";

        // The long inputs need str_repeat(), so they cannot live in the constant.
        $tests = self::TEST_STRINGS;
        $tests['long'] = str_repeat(
            "MacDonald_O'Sullivan{@email.com}(phone:123)/accénts_ànd_spécial_çhàrs. ",
            times: 10,
        );
        $tests['very_long'] = str_repeat(
            'Very_Long_Complex{String}@With(Many)Special/Characters\\And:Accents_Like_café_résumé_naïve. ',
            times: 50,
        );

        foreach ($tests as $label => $testString) {
            $report .= self::benchmarkString($label, $testString);
        }

        return $report . self::OPTIMISATION_NOTES;
    }

    /**
     * Time searchWords() on one input and return its report section.
     *
     * @return non-falsy-string
     */
    private static function benchmarkString(string $label, string $input): string
    {
        $length = strlen($input);
        $report = sprintf("%s (%d chars):\n", ucwords(str_replace('_', replace: ' ', subject: $label)), $length);
        $report .= '  Sample: ' . substr($input, offset: 0, length: 60) . "...\n";

        // The checksum keeps every warm-up result in use, so no call is a discarded pure call. The
        // last warm-up call also defines $result, because PHPStan's strict rules do not trust a
        // foreach body to run.
        $checksum = 0;
        foreach (array_fill(0, self::WARMUP - 1, $input) as $warmInput) {
            $checksum += strlen(StringManipulation::searchWords($warmInput) ?? '');
        }

        $result = StringManipulation::searchWords($input) ?? '';
        $checksum += strlen($result);

        // Build the input list before the clock starts, so the timing covers only the calls.
        $inputs = array_fill(0, self::ITERATIONS, $input);
        $start = microtime(as_float: true);
        foreach ($inputs as $timedInput) {
            $result = StringManipulation::searchWords($timedInput) ?? '';
        }

        $duration = microtime(as_float: true) - $start;
        $checksum += strlen($result);

        $opsPerSecond = (float) self::ITERATIONS / $duration;
        $usPerOp = ($duration * 1_000_000.0) / (float) self::ITERATIONS;

        $report .= '  Duration: ' . number_format($duration, decimals: 4) . " seconds\n";
        $report .= '  Operations/second: ' . number_format($opsPerSecond, decimals: 0) . "\n";
        $report .= '  Microseconds/operation: ' . number_format($usPerOp, decimals: 2) . "\n";
        $report .= "  Output checksum: {$checksum} chars\n";

        return "{$report}  Result: '" . substr($result, offset: 0, length: 50) . "...'\n\n";
    }
}
