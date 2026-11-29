<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

use function strtr;

/**
 * Tests for StringManipulation::strReplace().
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class StrReplaceTest extends TestCase
{
    /**
     * Overlapping pairs: str_replace() would chain a to z to y, strtr() replaces each byte once.
     */
    private const array OVERLAPPING_PAIRS = ['a' => 'z', 'z' => 'y'];

    /**
     * Replaces every occurrence of the search value in the subject.
     *
     * @param list<string>|string $search
     * @param list<string>|string $replace
     *
     * @throws ExpectationFailedException
     */
    // Search value not found.
    #[Test]
    #[TestWith(['pineapple', 'banana', 'I love apple.', 'I love apple.'])]
    // Basic test.
    #[TestWith(['a', 'b', 'a', 'b'])]
    // Replace multiple characters.
    #[TestWith([['H', 'W'], ['h', 'w'], 'Helloworld', 'helloworld'])]
    // Replace multiple occurrences of a single character.
    #[TestWith(['e', 'x', 'hello world', 'hxllo world'])]
    #[TestWith([['H', 'e', 'W'], ['h', 'x', 'w'], 'Hello World', 'hxllo world'])]
    #[TestWith(['apple', 'banana', 'I love apple.', 'I love banana.'])]
    public static function strReplace(
        array|string $search,
        array|string $replace,
        string $subject,
        string $expected,
    ): void {
        self::assertSame($expected, StringManipulation::strReplace($search, $replace, $subject));
    }

    /**
     * Replaces a single-character search and a two-character search with different results.
     *
     * @throws ExpectationFailedException
     */
    // A single character
    #[Test]
    #[TestWith(['a', 'z', 'banana', 'bznznz'])]
    // A two-character string
    #[TestWith(['an', 'z', 'banana', 'bzza'])]
    public static function singleAndDoubleCharacter(
        string $search,
        string $replace,
        string $subject,
        string $expected,
    ): void {
        self::assertSame($expected, StringManipulation::strReplace($search, $replace, $subject));
    }

    /**
     * Gives the same result for a string search and the equivalent array search.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function stringAndArraySearchAgree(): void
    {
        $result1 = StringManipulation::strReplace('a', replace: 'c', subject: 'abababa');
        $result2 = StringManipulation::strReplace(['a'], replace: ['c'], subject: 'abababa');

        // The two results are compared before the literal check, because Phan treats a variable as
        // constant after it.
        self::assertSame($result1, $result2);
        self::assertSame('cbcbcbc', $result1);

        // strtr() replaces each byte once. With one search value, str_replace() cannot chain a
        // replacement into another, so the result equals strtr() with the overlapping pairs.
        $expected = strtr('abcabc', self::OVERLAPPING_PAIRS);
        $actual = StringManipulation::strReplace('a', replace: 'z', subject: 'abcabc');
        self::assertSame($expected, $actual);
        self::assertSame('zbczbc', $actual);
    }

    /**
     * Handles an empty subject and an empty search value.
     *
     * @throws ExpectationFailedException
     */
    // An empty subject returns an empty string
    #[Test]
    #[TestWith(['a', 'b', '', ''])]
    // An empty search leaves a non-empty subject unchanged
    #[TestWith(['', 'x', 'abc', 'abc'])]
    public static function emptySubjectAndSearch(
        string $search,
        string $replace,
        string $subject,
        string $expected,
    ): void {
        self::assertSame($expected, StringManipulation::strReplace($search, $replace, $subject));
    }

    /**
     * Replaces correctly for array, empty, two-character and single-character searches.
     *
     * @param list<string>|string $search
     * @param list<string>|string $replace
     *
     * @throws ExpectationFailedException
     */
    // An array search
    #[Test]
    #[TestWith([['a'], ['b'], 'apple', 'bpple'])]
    // An empty search
    #[TestWith(['', 'x', 'apple', 'apple'])]
    // A two-character search
    #[TestWith(['pp', 'tt', 'apple', 'attle'])]
    // A single-character search
    #[TestWith(['p', 't', 'apple', 'attle'])]
    public static function searchShapes(
        array|string $search,
        array|string $replace,
        string $subject,
        string $expected,
    ): void {
        self::assertSame($expected, StringManipulation::strReplace($search, $replace, $subject));
    }

    /**
     * Replaces correctly for search values of length 1, 0 and 2.
     *
     * @throws ExpectationFailedException
     */
    // Length 1
    #[Test]
    #[TestWith(['x', 'y', 'xxx', 'yyy'])]
    // Length 0: an empty search changes nothing
    #[TestWith(['', 'y', 'xxx', 'xxx'])]
    // Length 2: the pairs do not overlap, so the last "x" stays
    #[TestWith(['xx', 'yy', 'xxx', 'yyx'])]
    public static function searchLengthBoundaries(
        string $search,
        string $replace,
        string $subject,
        string $expected,
    ): void {
        self::assertSame($expected, StringManipulation::strReplace($search, $replace, $subject));
    }

    /**
     * Replaces a list of search values in order: one replacement serves every search value, a
     * missing replacement is an empty string, and a later pair sees the output of an earlier pair.
     *
     * @param list<string> $search
     * @param list<string>|string $replace
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith([['a', 'b'], 'z', 'abc', 'zzc'])]
    #[TestWith([['a', 'b'], ['1'], 'abc', '1c'])]
    #[TestWith([['a', 'b'], ['b', 'c'], 'ab', 'cc'])]
    public static function searchLists(
        array $search,
        array|string $replace,
        string $subject,
        string $expected,
    ): void {
        self::assertSame($expected, StringManipulation::strReplace($search, $replace, $subject));
    }

    /**
     * Works on bytes and never scans its output again: an empty subject or replacement, a
     * replacement that makes a new match, invalid UTF-8 and a multi-byte search.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['', '', '', ''])]
    #[TestWith(['a', '', 'aaa', ''])]
    #[TestWith(['aa', 'a', 'aaaa', 'aa'])]
    #[TestWith(["\xFF", 'x', "a\xFFb", 'axb'])]
    #[TestWith(["\u{E9}", 'e', "caf\u{E9}", 'cafe'])]
    public static function byteEdgeCases(string $search, string $replace, string $subject, string $expected): void
    {
        self::assertSame($expected, StringManipulation::strReplace($search, $replace, $subject));
    }
}
