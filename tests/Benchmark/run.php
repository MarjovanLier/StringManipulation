<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Benchmark;

use function array_intersect_key;
use function array_keys;
use function fopen;
use function fwrite;
use function implode;

/*
 * Runs one benchmark by name, or all of them when no name is given:
 *
 *   composer benchmark [name]
 *   docker-compose run --rm tests composer benchmark [name]
 *
 * The composer script prepends vendor/autoload.php, so this file needs no require. A
 * require relative to __DIR__ breaks PHPStan's editor mode, which resolves __DIR__ against
 * a temporary copy of the file.
 *
 * Exit status: 0 on success, 1 on an unknown name or a failed write, 2 when the error
 * stream cannot take the message either.
 */

$benchmarks = [
    'comprehensive' => ComprehensiveBenchmark::class,
    'name-fix' => NameFixBenchmark::class,
    'remove-accents' => RemoveAccentsBenchmark::class,
    'remove-accents-complexity' => RemoveAccentsComplexityBenchmark::class,
    'search-words' => SearchWordsBenchmark::class,
    'string-manipulation' => StringManipulationBenchmark::class,
];

// No argument selects every benchmark; a known name selects that one; an unknown name selects none.
$requested = $argv[1] ?? null;
$selected = $requested === null ? $benchmarks : array_intersect_key($benchmarks, [$requested => true]);

$stderr = fopen('php://stderr', mode: 'wb');
if ($stderr === false) {
    exit(2);
}

$stdout = fopen('php://stdout', mode: 'wb');
if ($stdout === false) {
    $written = fwrite($stderr, data: "Cannot open php://stdout for writing.\n");
    exit($written === false ? 2 : 1);
}

if ($selected === []) {
    $names = implode(', ', array_keys($benchmarks));
    $written = fwrite($stderr, data: "Usage: composer benchmark [name]\nNames: {$names}\n");
    exit($written === false ? 2 : 1);
}

foreach ($selected as $name => $benchmark) {
    $written = fwrite($stdout, $benchmark::run() . "\n");
    if ($written === false) {
        $written = fwrite($stderr, data: "Cannot write the {$name} report to php://stdout.\n");
        exit($written === false ? 2 : 1);
    }
}
