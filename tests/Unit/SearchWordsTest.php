<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Unit;

use MarjovanLier\StringManipulation\StringManipulation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Tests for StringManipulation::searchWords().
 *
 * @internal
 */
#[CoversClass(StringManipulation::class)]
final class SearchWordsTest extends TestCase
{
    /**
     * Normalises words for search.
     *
     * @throws ExpectationFailedException
     */
    // Basic tests
    #[Test]
    #[TestWith(['MacDonald', 'macdonald'])]
    #[TestWith(['Hello World', 'hello world'])]
    #[TestWith(['Hèllo Wørld', 'hello world'])]
    #[TestWith(['a/b/c', 'a b c'])]
    #[TestWith(['hello_world', 'hello world'])]
    // Unlisted special characters
    #[TestWith(['[Hello*World!]', '[hello world!]'])]
    public static function searchWords(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Handles numbers, special characters, extra spaces and the empty string.
     *
     * @throws ExpectationFailedException
     */
    // Passing numbers
    #[Test]
    #[TestWith(['12345', '12345'])]
    // Passing special characters
    #[TestWith(['!@#$%', '! #$%'])]
    // Passing strings with extra spaces
    #[TestWith(['  hello   world  ', 'hello world'])]
    // Passing strings with mixed special characters and extra spaces
    #[TestWith(['hello / world', 'hello world'])]
    #[TestWith(['  hello / world  ', 'hello world'])]
    // Line 100 mutation: EmptyStringToNotEmpty
    // Test that preg_replace returning null is handled correctly
    #[TestWith(['', ''])]
    // A form feed is kept on every PHP version, although PHP 8.6 adds it to trim()'s default list
    #[TestWith(["\fCafe\f", "\fcafe\f"])]
    public static function searchWordsNegative(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Returns null for null input.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public static function searchWordsNullInput(): void
    {
        self::assertNull(StringManipulation::searchWords(words: null));
    }

    /**
     * Converts special characters from the searchChars array to spaces.
     *
     * Test each character from the searchChars array: {, }, (, ), /, \, @, :, ", ?, ,, ., _
     *
     * @throws ExpectationFailedException
     */
    // Characters that were NOT being tested (6 surviving mutations):
    #[Test]
    #[TestWith(['hello}world', 'hello world'])]
    #[TestWith(['hello)world', 'hello world'])]
    #[TestWith(['hello\\world', 'hello world'])]
    #[TestWith(['hello:world', 'hello world'])]
    #[TestWith(['hello,world', 'hello world'])]
    #[TestWith(['hello.world', 'hello world'])]
    public static function searchWordsSpecialCharacters(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Converts a double quote to a space.
     *
     * Line 90 mutation: RemoveArrayItem for " (double quote)
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['hello"world', 'hello world'])]
    #[TestWith(['"quoted"', 'quoted'])]
    #[TestWith(['say "hello" world', 'say hello world'])]
    public static function searchWordsDoubleQuote(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Converts a question mark to a space.
     *
     * Line 90 mutation: RemoveArrayItem for ? (question mark)
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['hello?world', 'hello world'])]
    #[TestWith(['what?where?', 'what where'])]
    #[TestWith(['question?', 'question'])]
    public static function searchWordsQuestionMark(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Converts an at symbol to a space.
     *
     * Line 90 mutation: RemoveArrayItem for @ (at symbol)
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(['hello@world', 'hello world'])]
    #[TestWith(['user@domain', 'user domain'])]
    public static function searchWordsAtSymbol(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Converts an opening parenthesis and an opening brace to a space.
     *
     * @throws ExpectationFailedException
     */
    // Line 90 mutation: RemoveArrayItem for ( (opening parenthesis)
    #[Test]
    #[TestWith(['hello(world', 'hello world'])]
    #[TestWith(['(test', 'test'])]
    // Line 90 mutation: RemoveArrayItem for { (opening brace)
    #[TestWith(['hello{world', 'hello world'])]
    #[TestWith(['{test}', 'test'])]
    public static function searchWordsOpeningBrackets(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Converts a forward slash and an underscore to a space.
     *
     * @throws ExpectationFailedException
     */
    // Line 90 mutation: RemoveArrayItem for / (forward slash)
    #[Test]
    #[TestWith(['hello/world', 'hello world'])]
    #[TestWith(['path/to/file', 'path to file'])]
    // Line 90 mutation: RemoveArrayItem for _ (underscore)
    #[TestWith(['hello_world', 'hello world'])]
    #[TestWith(['snake_case_name', 'snake case name'])]
    public static function searchWordsSlashUnderscore(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }

    /**
     * Works on bytes: invalid UTF-8 passes through with ASCII lowercased, NUL bytes are trimmed,
     * and the form feed and tab are neither trimmed nor mapped.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[TestWith(["\xFF\xFE", "\xFF\xFE"])]
    #[TestWith(["Caf\xC3", "caf\xC3"])]
    #[TestWith(["\0hello\0", 'hello'])]
    #[TestWith(["\fhello", "\fhello"])]
    #[TestWith(["tab\there", "tab\there"])]
    #[TestWith(['   ', ''])]
    #[TestWith(['A__B', 'a b'])]
    #[TestWith(['a   b', 'a b'])]
    #[TestWith(["\u{201C}Quoted\u{201D}", 'quoted'])]
    public static function searchWordsByteEdgeCases(string $input, string $expected): void
    {
        self::assertSame($expected, StringManipulation::searchWords($input));
    }
}
