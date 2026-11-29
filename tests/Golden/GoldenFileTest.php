<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Golden;

use JsonException;
use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionMethod;
use stdClass;

use function array_keys;
use function array_map;
use function array_merge;
use function basename;
use function class_exists;
use function current;
use function file_get_contents;
use function get_class_methods;
use function get_object_vars;
use function glob;
use function hex2bin;
use function is_array;
use function json_decode;
use function ksort;

use const JSON_THROW_ON_ERROR;

/**
 * Golden file tests: every StringManipulation call that the unit tests make, kept as JSON with its result.
 *
 * The files in fixtures/ hold no PHP, so a port of the library to another language can replay them.
 * Each file mirrors one class in tests/Unit and lists its cases. A case names the test class, the test
 * method and the data set (null for a test without TestWith rows), and lists the calls that test makes,
 * in order, with the arguments as passed. A string that is not valid UTF-8 is stored as
 * {"bytes": "<hex>"}.
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class GoldenFileTest extends TestCase
{
    /**
     * The golden files, one per class in tests/Unit.
     */
    private const string FIXTURES = __DIR__ . '/fixtures';

    /**
     * The unit tests that the golden files mirror.
     */
    private const string UNIT_TESTS = __DIR__ . '/../Unit';

    /**
     * The namespace of the classes in UNIT_TESTS.
     */
    private const string UNIT_NAMESPACE = 'MarjovanLier\\StringManipulation\\Tests\\Unit\\';

    /**
     * Gives the recorded result for every recorded call.
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    #[Test]
    public static function replaysEveryCall(): void
    {
        foreach (self::cases() as $case) {
            $dataSet = $case->dataSet === null ? '' : self::integer($case->dataSet);
            $label = self::text($case->testClass) . '::' . self::text($case->test) . "#{$dataSet}";

            foreach (self::objects($case->calls) as $index => $call) {
                // Reflection reaches the private isValidTimePart() as well, as IsValidTimePartTest does.
                $method = new ReflectionMethod(StringManipulation::class, self::text($call->method));
                $arguments = array_map(self::decode(...), self::values($call->arguments));

                self::assertSame(self::decode($call->result), $method->invoke(null, ...$arguments), "{$label}/{$index}");
            }
        }
    }

    /**
     * Holds a case for every test method in tests/Unit and for every TestWith row, and nothing else.
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    #[Test]
    public static function coversEveryUnitTest(): void
    {
        $files = glob(self::UNIT_TESTS . '/*Test.php');
        self::assertIsArray($files);

        $expected = [];
        foreach ($files as $file) {
            $testClass = basename($file, suffix: '.php');
            $class = self::UNIT_NAMESPACE . $testClass;
            self::assertTrue(class_exists($class));

            foreach (get_class_methods($class) as $name) {
                $method = new ReflectionMethod($class, $name);
                $rows = $method->getAttributes(TestWith::class);
                if ($method->getAttributes(Test::class) !== []) {
                    // PHPUnit numbers TestWith rows from 0 in attribute order, which array_keys() gives.
                    $expected["{$testClass}::{$name}"] = $rows === [] ? [null] : array_keys($rows);
                }
            }
        }

        $actual = [];
        foreach (self::cases() as $case) {
            $actual[self::text($case->testClass) . '::' . self::text($case->test)][] = $case->dataSet === null
                ? null
                : self::integer($case->dataSet);
        }

        ksort($expected);
        ksort($actual);
        self::assertSame($expected, $actual);
    }

    /**
     * Reads the cases of every golden file.
     *
     * @return list<stdClass>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function cases(): array
    {
        $files = glob(self::FIXTURES . '/*.json');
        if ($files === false) {
            self::fail('The golden files cannot be listed.');
        }

        return array_merge(...array_map(self::json(...), $files));
    }

    /**
     * Reads the cases of one golden file.
     *
     * @return list<stdClass>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function json(string $file): array
    {
        $contents = file_get_contents($file);
        self::assertIsString($contents);

        try {
            return self::objects(json_decode($contents, associative: false, flags: JSON_THROW_ON_ERROR));
        } catch (JsonException $jsonException) {
            self::fail("{$file}: {$jsonException->getMessage()}");
        }
    }

    /**
     * Turns a fixture value back into its PHP value: {"bytes": "<hex>"} becomes the raw string, and any
     * other JSON object becomes an array.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function decode(mixed $value): mixed
    {
        if (!is_array($value) && !$value instanceof stdClass) {
            return $value;
        }

        $items = is_array($value) ? $value : get_object_vars($value);
        if (array_keys($items) !== ['bytes']) {
            return array_map(self::decode(...), $items);
        }

        // The only key is "bytes", so current() is its hex value.
        $bytes = hex2bin(self::text(current($items)));
        self::assertIsString($bytes);

        return $bytes;
    }

    /**
     * Narrows a fixture value to an int.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function integer(mixed $value): int
    {
        self::assertIsInt($value);

        return $value;
    }

    /**
     * Narrows a fixture value to a list of objects.
     *
     * @return list<stdClass>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function objects(mixed $value): array
    {
        self::assertIsList($value);
        self::assertContainsOnlyInstancesOf(stdClass::class, $value);

        return $value;
    }

    /**
     * Narrows a fixture value to a string.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function text(mixed $value): string
    {
        self::assertIsString($value);

        return $value;
    }

    /**
     * Narrows a fixture value to a list.
     *
     * @return list<mixed>
     *
     * @throws ExpectationFailedException
     */
    private static function values(mixed $value): array
    {
        self::assertIsList($value);

        return $value;
    }
}
