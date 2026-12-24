<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Benchmark;

use Closure;
use MarjovanLier\StringManipulation\StringManipulation;

use function array_fill;
use function microtime;
use function number_format;
use function str_repeat;
use function strlen;

/**
 * Performance benchmark tests for StringManipulation methods.
 *
 * Every timed loop runs through measure(), so each figure includes the cost of one closure
 * call per iteration on top of the measured method.
 *
 * Run with: composer benchmark string-manipulation
 * In Docker: docker-compose run --rm tests composer benchmark string-manipulation
 *
 * @internal
 */
final readonly class StringManipulationBenchmark
{
    /**
     * Timed calls per measurement
     */
    private const int ITERATIONS = 10_000;

    /**
     * Timed calls for the long removeAccents() input: a tenth of ITERATIONS, because the input
     * is ten times longer
     */
    private const int LONG_ITERATIONS = 1_000;

    /**
     * Test data for benchmarks
     */
    private const array TEST_STRINGS = [
        'simple' => 'Hello World',
        'accented' => 'Héllö Wörld with àccénts',
        'long' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
        'special' => 'Test@String_With{Special}Characters(2023)',
        'unicode' => 'Test with \\u00c0\\u00c1\\u00c2 unicode escapes',
    ];

    /**
     * Names to run through nameFix()
     */
    private const array TEST_NAMES = [
        'mcdonald' => 'mcdonald',
        'van der waals' => 'van der waals',
        "O'Brien" => "O'Brien",
        'MacDonald' => 'MacDonald',
        'de la Cruz' => 'de la Cruz',
    ];

    /**
     * Date and format pairs to run through isValidDate()
     */
    private const array TEST_DATES = [
        'Valid datetime' => ['2023-12-25 14:30:00', 'Y-m-d H:i:s'],
        'Valid date only' => ['2023-12-25', 'Y-m-d'],
        'Invalid date' => ['2023-02-30 12:00:00', 'Y-m-d H:i:s'],
        'Invalid format' => ['25/12/2023', 'Y-m-d'],
    ];

    /**
     * Run all benchmarks and return the complete report text.
     *
     * @return non-falsy-string
     */
    public static function run(): string
    {
        $report = "StringManipulation Performance Benchmarks\n";
        $report .= "=========================================\n";
        $report .= 'Iterations per test: ' . self::ITERATIONS . "\n\n";

        return $report
            . self::benchmarkStrReplace()
            . self::benchmarkRemoveAccents()
            . self::benchmarkNameFix()
            . "\n"
            . self::benchmarkSearchWords()
            . "\n"
            . self::benchmarkUtf8Ansi()
            . self::benchmarkIsValidDate()
            . "\n";
    }

    /**
     * Benchmark the strReplace method.
     *
     * @return non-falsy-string
     */
    private static function benchmarkStrReplace(): string
    {
        $report = "strReplace Benchmark:\n";

        // Single character replacement
        [$singleCharTime] = self::measure(
            static fn(): string => StringManipulation::strReplace('o', 'a', self::TEST_STRINGS['simple']),
            self::ITERATIONS,
        );
        $report .= '  Single character replacement: ' . number_format($singleCharTime, decimals: 3) . " ms\n";

        // Array replacement
        [$arrayTime] = self::measure(
            static fn(): string => StringManipulation::strReplace(['e', 'o'], ['a', 'i'], self::TEST_STRINGS['simple']),
            self::ITERATIONS,
        );
        $report .= '  Array replacement: ' . number_format($arrayTime, decimals: 3) . " ms\n";

        // Long string replacement
        [$longStringTime] = self::measure(
            static fn(): string => StringManipulation::strReplace('dolor', 'happiness', self::TEST_STRINGS['long']),
            self::ITERATIONS,
        );

        return "{$report}  Long string replacement: " . number_format($longStringTime, decimals: 3) . " ms\n\n";
    }

    /**
     * Benchmark the removeAccents method.
     *
     * @return non-falsy-string
     */
    private static function benchmarkRemoveAccents(): string
    {
        $report = "removeAccents Benchmark:\n";

        // First call (populates cache)
        $start = microtime(as_float: true);
        $result = StringManipulation::removeAccents(self::TEST_STRINGS['accented']);
        $firstCallTime = microtime(as_float: true) - $start;
        $sink = strlen($result);
        $report .= '  First call (cache population): ' . number_format($firstCallTime * 1000.0, decimals: 3) . " ms\n";

        // Subsequent calls (using cache)
        [$cachedTime, $result] = self::measure(
            static fn(): string => StringManipulation::removeAccents(self::TEST_STRINGS['accented']),
            self::ITERATIONS,
        );
        $sink += strlen($result);
        $report .= '  Cached calls: ' . number_format($cachedTime, decimals: 3) . " ms\n";

        // Long string with accents
        $longAccented = str_repeat(self::TEST_STRINGS['accented'], times: 10);
        [$longTime, $result] = self::measure(
            static fn(): string => StringManipulation::removeAccents($longAccented),
            self::LONG_ITERATIONS,
        );
        $sink += strlen($result);
        $report .= '  Long string: ' . number_format($longTime, decimals: 3) . " ms\n";

        return $report . "  Output checksum: {$sink} chars\n\n";
    }

    /**
     * Benchmark the nameFix method.
     *
     * @return non-falsy-string
     */
    private static function benchmarkNameFix(): string
    {
        $report = "nameFix Benchmark:\n";

        foreach (self::TEST_NAMES as $name => $input) {
            [$time] = self::measure(static fn(): ?string => StringManipulation::nameFix($input), self::ITERATIONS);
            $report .= "  {$name}: " . number_format($time, decimals: 3) . " ms\n";
        }

        return $report;
    }

    /**
     * Benchmark the searchWords method.
     *
     * @return non-falsy-string
     */
    private static function benchmarkSearchWords(): string
    {
        $report = "searchWords Benchmark:\n";

        foreach (self::TEST_STRINGS as $type => $string) {
            [$time] = self::measure(static fn(): ?string => StringManipulation::searchWords($string), self::ITERATIONS);
            $report .= "  {$type} string: " . number_format($time, decimals: 3) . " ms\n";
        }

        return $report;
    }

    /**
     * Benchmark the utf8Ansi method.
     *
     * @return non-falsy-string
     */
    private static function benchmarkUtf8Ansi(): string
    {
        [$time, $result] = self::measure(
            static fn(): string => StringManipulation::utf8Ansi(self::TEST_STRINGS['unicode']),
            self::ITERATIONS,
        );

        $report = "utf8Ansi Benchmark:\n";
        $report .= '  Unicode escape decoding: ' . number_format($time, decimals: 3) . " ms\n";

        return "{$report}  Output length: " . strlen($result) . " chars\n\n";
    }

    /**
     * Benchmark the isValidDate method.
     *
     * @return non-falsy-string
     */
    private static function benchmarkIsValidDate(): string
    {
        $report = "isValidDate Benchmark:\n";

        foreach (self::TEST_DATES as $type => [$date, $format]) {
            [$time] = self::measure(
                static fn(): bool => StringManipulation::isValidDate($date, $format),
                self::ITERATIONS,
            );
            $report .= "  {$type}: " . number_format($time, decimals: 3) . " ms\n";
        }

        return $report;
    }

    /**
     * Call the operation the given number of times and return the elapsed milliseconds and the
     * last result, so the caller keeps every result in use.
     *
     * @template TResult
     *
     * @param Closure(): TResult $operation
     * @param positive-int $iterations
     *
     * @return array{float, TResult}
     */
    private static function measure(Closure $operation, int $iterations): array
    {
        // Build the call list before the clock starts, so the timing covers only the calls. The
        // first timed call sits outside the loop, so $result is defined without trusting the loop to run.
        // __invoke() is spelled out because phpforge rejects variable function calls, and Mago
        // types __invoke() as mixed, so the @var tags restate the closure's declared return type.
        $calls = array_fill(0, $iterations - 1, $operation);
        $start = microtime(as_float: true);
        /** @var TResult $result */
        $result = $operation->__invoke();
        foreach ($calls as $call) {
            /** @var TResult $result */
            $result = $call->__invoke();
        }

        return [(microtime(as_float: true) - $start) * 1000.0, $result];
    }
}
