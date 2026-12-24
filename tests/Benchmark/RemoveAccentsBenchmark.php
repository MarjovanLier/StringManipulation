<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Benchmark;

use MarjovanLier\StringManipulation\StringManipulation;

use function array_fill;
use function microtime;
use function number_format;
use function sprintf;
use function str_repeat;
use function strlen;
use function ucfirst;

/**
 * Performance and correctness benchmark for removeAccents().
 *
 * Run with: composer benchmark remove-accents
 * In Docker: docker-compose run --rm tests composer benchmark remove-accents
 *
 * @internal
 */
final readonly class RemoveAccentsBenchmark
{
    /**
     * Untimed calls per string before measurement starts
     */
    private const int WARMUP = 100;

    /**
     * Timed calls per string
     */
    private const int ITERATIONS = 10_000;

    /**
     * Test strings of various lengths with accent characters
     */
    private const array TEST_STRINGS = [
        'short' => 'Short string with àccénts and spéciàl chàràcters',
        'medium' => '',
        'long' => '',
    ];

    /**
     * Sample inputs for quick correctness verification
     */
    private const array CORRECTNESS_SAMPLES = [
        'Café Münchën',
        'Naïve résumé',
        'Zürich Köln',
        'Ångström Ålesund',
    ];

    /**
     * Run all removeAccents() benchmarks and return the complete report text.
     *
     * @return non-falsy-string
     */
    public static function run(): string
    {
        $report = "removeAccents() Performance Benchmark\n";
        $report .= "=====================================\n\n";

        // The medium and long inputs need str_repeat(), so they cannot live in the constant.
        $testStrings = self::TEST_STRINGS;
        $testStrings['medium'] = str_repeat(
            'Thîs ís à lóngér strîng wîth múltîplé àccénts ànd spéciàl chàràcters like ñ, ç, ü, ä, ö. ',
            times: 10,
        );
        $testStrings['long'] = str_repeat(
            'Ëxtrémély lóng tést strîng wîth númérôús àccéntéd chàràctérs fôr pérfôrmàncé téstîng. ',
            times: 100,
        );

        foreach ($testStrings as $label => $testString) {
            $report .= self::benchmarkString($label, $testString);
        }

        return $report . self::correctness();
    }

    /**
     * Time removeAccents() on one input and return its report section.
     *
     * @return non-falsy-string
     */
    private static function benchmarkString(string $label, string $input): string
    {
        $length = strlen($input);
        $report = sprintf("%s string (Length: %d chars):\n", ucfirst($label), $length);

        // The last warm-up call also defines $result, because PHPStan's strict rules do not trust
        // a foreach body to run.
        $sink = 0;
        foreach (array_fill(0, self::WARMUP - 1, $input) as $warmInput) {
            $sink += strlen(StringManipulation::removeAccents($warmInput));
        }

        $result = StringManipulation::removeAccents($input);
        $sink += strlen($result);

        // Build the input list before the clock starts, so the timing covers only the calls.
        $inputs = array_fill(0, self::ITERATIONS, $input);
        $start = microtime(as_float: true);
        foreach ($inputs as $timedInput) {
            $result = StringManipulation::removeAccents($timedInput);
        }

        $duration = microtime(as_float: true) - $start;
        $sink += strlen($result);

        $opsPerSecond = (float) self::ITERATIONS / $duration;
        $usPerOp = ($duration * 1_000_000.0) / (float) self::ITERATIONS;

        $report .= '  Duration: ' . number_format($duration, decimals: 4) . " seconds\n";
        $report .= '  Operations/second: ' . number_format($opsPerSecond, decimals: 0) . "\n";
        $report .= '  Microseconds/operation: ' . number_format($usPerOp, decimals: 2) . "\n";

        return $report . "  Output checksum: {$sink} chars\n\n";
    }

    /**
     * Return the correctness verification samples with their results.
     *
     * @return non-falsy-string
     *
     * @psalm-pure
     */
    private static function correctness(): string
    {
        $report = "Correctness Verification:\n";
        $report .= "========================\n";
        foreach (self::CORRECTNESS_SAMPLES as $sample) {
            $result = StringManipulation::removeAccents($sample);
            $report .= "'{$sample}' → '{$result}'\n";
        }

        return $report;
    }
}
