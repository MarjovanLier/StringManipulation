<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation;

use DateTimeImmutable;
use SensitiveParameter;

use function array_map;
use function checkdate;
use function date_create_immutable_from_format;
use function date_parse;
use function explode;
use function implode;
use function max;
use function min;
use function preg_replace;
use function preg_split;
use function str_replace;
use function strtolower;
use function strtoupper;
use function strtr;
use function trim;
use function ucwords;

use const PREG_SPLIT_DELIM_CAPTURE;

/**
 * Class StringManipulation.
 *
 * This class offers a comprehensive suite of static methods for a variety of string operations,
 * making it an indispensable resource for tasks involving string manipulation or validation. Utilising a blend of
 * advanced algorithms and efficient coding practices.
 * Operations include:
 * - String transformation: Modifying the format or structure of a string.
 * - Accent removal: Eliminating accents from characters within a string.
 * - String replacement: Substituting specific substrings within a string with alternative substrings.
 * - Date validation: Verifying the validity of a given date string against a specified format.
 *
 * Each method within this class is meticulously crafted to execute a distinct operation,
 * allowing for their independent utilisation. This attribute renders the class a versatile
 * tool for any string manipulation or validation endeavours.
 *
 * @api
 *
 * @psalm-mutable searchWords(), nameFix() and isValidDate() read or set global state (see each method).
 */
final readonly class StringManipulation
{
    /**
     * The characters trim() strips, spelled out because PHP 8.6 adds "\f" to trim()'s default list.
     */
    private const string TRIM_CHARACTERS = " \t\n\r\0\x0B";

    /**
     * Transforms a string into a format suitable for database searching.
     *
     * This function performs several transformations on the input string to make it suitable for
     * searching within a database using a single-pass algorithm for optimal O(n) performance.
     * The transformations include:
     * - Converting to lowercase for case-insensitive search
     * - Replacing special characters with spaces (e.g., '{', '}', '(', ')', etc.)
     * - Removing accents from characters for normalized search
     * - Reducing multiple spaces to a single space
     *
     * Optimization: Uses pre-computed SEARCH_WORDS_MAPPING constant for O(1) lookup with strtr().
     * All mappings are defined at compile-time, eliminating runtime array construction.
     *
     * @param null|string $words The input string to be transformed for search. If null, returns null.
     *
     * @return null|string The transformed string suitable for database search, or null if input was null.
     *
     * @example
     * searchWords('John_Doe@Example.com'); // Returns 'john doe example com'
     * searchWords('McDonald'); // Returns 'mcdonald'
     * searchWords('Café Münchën'); // Returns 'cafe munchen'
     * searchWords(null); // Returns null
     *
     * @psalm-impure preg_replace() sets the global PCRE error state read by preg_last_error().
     */
    public static function searchWords(?string $words): ?string
    {
        // Early return for null input
        if ($words === null) {
            return null;
        }

        // Single-pass character transformation with strtr() using pre-computed constant
        $result = strtr($words, AccentNormalization::SEARCH_WORDS_MAPPING);

        // Final cleanup: reduce multiple spaces to single space and trim. One trim at the end is
        // enough: no mapping key holds a character that trim() strips, so trimming first changed
        // nothing.
        return trim(self::regexReplace('# {2,}#', ' ', $result), self::TRIM_CHARACTERS);
    }


    /**
     * Fixes a given last name to conform to specific naming standards.
     *
     * This function performs several transformations on the input last name using
     * optimized single-pass algorithms for improved O(n) performance:
     * - Converts the string from UTF-8 to ANSI encoding using the `utf8Ansi` function.
     * - Removes any accents or special characters using the `removeAccents` function.
     * - Reduces multiple spaces to a single space.
     * - Capitalizes each part of a hyphenated name.
     * - Corrects common prefixes like 'van', 'von', 'de', etc. to have proper casing.
     * - Capitalises a 'mc'/'mac' prefix and the letter after it, when no letter comes before the
     *   prefix and no space after it.
     *
     * Optimization: Consolidates regex operations and reduces string passes for 2-3x improvement.
     *
     * @param null|string $lastName The last name to be fixed. If null, returns null.
     *
     * @return null|string The fixed last name according to the standards, or null if input was null.
     *
     * @example
     * nameFix('mcdonald'); // Returns 'McDonald'
     * nameFix('van der waals'); // Returns 'van der Waals'
     * nameFix('o\'brien-smith'); // Returns 'O\'brien-Smith': an apostrophe does not start a word
     * nameFix(null); // Returns null
     *
     * @psalm-impure The preg_*() calls set the global PCRE error state read by preg_last_error().
     */
    public static function nameFix(#[SensitiveParameter] ?string $lastName): ?string
    {
        if ($lastName === null) {
            return null;
        }

        // First pass: basic cleaning and character conversion
        $lastName = trim(self::utf8Ansi($lastName), self::TRIM_CHARACTERS);
        $lastName = self::removeAccents($lastName);
        $lastName = self::regexReplace('# {2,}#', ' ', $lastName);

        // Single pass: capitalize words in hyphenated names
        $lastName = implode('-', array_map(ucwords(...), explode('-', strtolower($lastName))));

        // Fix the prefixes van, von, den, der, des, de, du, la and le to lowercase. After strtolower()
        // and ucwords() a prefix is either already lowercase or capitalised on its first letter only,
        // so lowering that first letter is enough.
        $lastName = self::regexReplace(
            ['#\bV(?=(?:an|on)\b)#', '#\bD(?=(?:e[nrs]?|u)\b)#', '#\bL(?=[ae]\b)#'],
            ['v', 'd', 'l'],
            $lastName,
        );

        // Capitalise each Mc or Mac prefix and the letter after it. A prefix has no letter before
        // it (a digit or an apostrophe is fine) and no space after it, and a run such as "macmac"
        // is one prefix after another. Invalid UTF-8 fails the /u pattern, so the name stays as it is.
        // preg_split() with the delimiters captured gives the text between matches, the prefixes and
        // the letters after them in turn, so each part's index modulo 3 says which it is.
        $parts = preg_split('#(?<!\p{L})((?:[Mm]a?c)+)(?! )([a-z]?)#u', $lastName, flags: PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $lastName;
        }

        $fixed = '';
        foreach ($parts as $index => $part) {
            $fixed .= match ($index % 3) {
                1 => str_replace('m', replace: 'M', subject: $part),
                2 => strtoupper($part),
                default => $part,
            };
        }

        return $fixed;
    }


    /**
     * Converts UTF-8 encoded characters to their ANSI counterparts.
     *
     * This function takes a string as an input, which should be encoded in UTF-8. It then converts each UTF-8 encoded
     * character in the string to its corresponding ANSI encoded character.
     *
     * The function uses the predefined constant UTF8_ANSI2 as a mapping array for character conversion. Each key in
     * this array is a UTF-8 encoded character, and its corresponding value is the ANSI encoded character.
     *
     * For example, the UTF-8 encoded character 'é' will be converted to the ANSI encoded character 'e'.
     *
     * This function is useful when you need to convert a string from UTF-8 encoding to ANSI encoding, especially when
     * processing text for storage in a database or file system that does not support UTF-8 encoding.
     *
     * @param null|string $value The input string to be converted from UTF-8 to ANSI. If null, the function will return
     *                            an empty string.
     *
     * @return string The converted string in ANSI encoding.
     *
     * @psalm-pure
     */
    public static function utf8Ansi(?string $value = ''): string
    {
        if ($value === null) {
            return '';
        }

        return strtr($value, UnicodeMappings::UTF8_ANSI2);
    }


    /**
     * Removes accents and special characters from a string.
     *
     * This function uses the pre-computed ACCENT_MAPPING constant for O(1) character
     * lookup with strtr(). The mapping is defined at compile-time, eliminating
     * runtime array construction overhead.
     *
     * @param string $str The input string from which accents and special characters need to be removed.
     *
     * @return string The transformed string without accents and special characters.
     *
     * @see ACCENT_MAPPING
     *
     * @psalm-pure
     */
    public static function removeAccents(string $str): string
    {
        return strtr($str, AccentNormalization::ACCENT_MAPPING);
    }


    /**
     * Replaces all occurrences of the search string(s) with the corresponding replacement string(s) in the subject.
     *
     * This method wraps the built-in PHP str_replace function. It accepts three parameters:
     * - $search: The value(s) being searched for within the subject. This can be a single string or an array of
     *   strings.
     * - $replace: The replacement value(s) for the found search values. This can be a single string or an array of
     *   strings.
     * - $subject: The string within which the search and replacement is to be performed.
     *
     * It returns a new string wherein every occurrence of each search value has been substituted with the
     * corresponding replacement value.
     *
     * This method is particularly useful for replacing multiple distinct substrings within a string, or when the same
     * set of replacements needs to be applied across multiple strings.
     *
     * @param string|string[] $search The value(s) being searched for within the subject.
     * @param string|string[] $replace The replacement value(s) for the found search values.
     * @param string $subject The string within which the search and replacement are to be performed.
     *
     * @return string A string where every occurrence of each search value has been substituted with the corresponding
     *                replacement value.
     *
     * @psalm-pure
     */
    public static function strReplace(array|string $search, array|string $replace, string $subject): string
    {
        // A strtr() path for single-character searches used to sit here. Measured on PHP 8.4 and 8.5, its
        // type and length checks cost more than strtr() saved, and both functions give the same result.
        return str_replace($search, $replace, $subject);
    }


    /**
     * Validates a date string against a specified format and checks for logical errors.
     *
     * This function checks if the provided date string matches the given format and if the date is logically valid.
     * It uses date_create_immutable_from_format() to create a DateTimeImmutable object from the given date string and
     * format. If the date string and the format match, it extracts the date and time components and validates them.
     * The validation includes:
     * - Checking if the month/day/year combination is valid using checkdate()
     * - Verifying that hours are within 0-23
     * - Verifying that minutes and seconds are within 0-59
     *
     * This function is useful when validating date inputs, where the date needs to be checked for both format and
     * logical validity (e.g., preventing invalid dates like February 30).
     *
     * @param string $date The date string to validate. This should be a string representing a date.
     * @param string $format The expected date format. Default is 'Y-m-d H:i:s'. This should be a string representing
     *                        the expected format of the date.
     *
     * @return bool Returns true if the date string matches the format and is logically valid, false otherwise.
     *
     * @example
     * isValidDate('2023-09-06 12:30:00');          // true
     * isValidDate('2012-02-28', 'Y-m-d');          // true
     * isValidDate('2012-02-30 12:12:12');          // false (invalid date)
     * isValidDate('2023-09-06', 'Y-m-d');          // true
     * isValidDate('06-09-2023', 'd-m-Y');          // true
     * isValidDate('2023-09-06 12:30:00', 'Y-m-d'); // false (format mismatch)
     * isValidDate('2023-12-25 25:00:00');          // false (invalid hour)
     *
     * The date is read in UTC, whatever the default timezone is, so a time that a daylight saving change
     * skips elsewhere is still valid. Fields that the format leaves out come from the current time.
     *
     * @psalm-impure The date functions read the current time, which is global state.
     */
    public static function isValidDate(string $date, string $format = 'Y-m-d H:i:s'): bool
    {
        // The "e\#" prefix reads the timezone "UTC" and a literal "#" ahead of the caller's format, so the date
        // is read in UTC. The format check below uses the caller's format alone.
        $dateTime = date_create_immutable_from_format("e\\#{$format}", "UTC#{$date}");

        if (!$dateTime instanceof DateTimeImmutable || $dateTime->format($format) !== $date) {
            return false;
        }

        /**
         * @var array{year: int, month: int, day: int, hour: int, minute: int, second: int} $dateParts
         */
        $dateParts = date_parse($dateTime->format('Y-m-d H:i:s'));

        return self::isValidTimePart($dateParts);
    }


    /**
     * Trims characters from the beginning and end of a string.
     *
     * This function is a stricter version of the built-in PHP trim function. It takes a string and an optional string
     * of characters as inputs. The function trims the specified characters from the beginning and end of the input
     * string. If no characters are specified, it trims whitespace characters by default. The characters that are
     * trimmed by default are: " " (ASCII 32 (0x20)), an ordinary space.
     * "\t" (ASCII 9 (0x09)), a tab.
     * "\n" (ASCII 10 (0x0A)), a new line (line feed).
     * "\r" (ASCII 13 (0x0D)), a carriage return.
     * "\0" (ASCII 0 (0x00)), the NUL-byte.
     * "\x0B" (ASCII 11 (0x0B)), a vertical tab.
     *
     * This function is useful when you need to remove certain characters from the start and end of a string,
     * especially when cleaning up user input or processing text.
     *
     * @param string $string The input string from which characters will be trimmed.
     * @param string $characters Optional. The characters to be trimmed from the string. Defaults to " \t\n\r\0\x0B".
     *
     * @return string Returns the trimmed string.
     *
     * @psalm-pure
     */
    public static function trim(string $string, string $characters = self::TRIM_CHARACTERS): string
    {
        return trim($string, $characters);
    }


    /**
     * Check if the date and time parts are valid.
     *
     * This function takes an associative array as an input, which represents the different parts of a date and time.
     * The array should contain the following keys: 'year', 'month', 'day', 'hour', 'minute', and 'second'.
     * Each key should have an integer value representing the corresponding part of a date/time.
     *
     * The function checks if the date parts (year, month, day) form a valid date using checkdate(),
     * and if the time parts are within their valid ranges: hour 0-23, minute 0-59 and second 0-59.
     * If all these parts are valid, the function returns true; otherwise, it returns false.
     *
     * This function is useful when validating date and time inputs, ensuring both the date and time parts
     * are logically valid.
     *
     * @param array{year: int, month: int, day: int, hour: int, minute: int, second: int} $dateParts An associative array containing the date and time parts. Each key should have an integer value.
     *
     * @return bool Returns true if both the date and time parts are valid, false otherwise.
     *
     * @psalm-pure
     */
    private static function isValidTimePart(array $dateParts): bool
    {
        $isValidDate = checkdate($dateParts['month'], $dateParts['day'], $dateParts['year']);
        $lowestTimePart = min($dateParts['hour'], $dateParts['minute'], $dateParts['second']);

        // Each part minus its upper bound (23 for the hour, 59 otherwise) is at most 0 when all are in range.
        $highestOverflow = max($dateParts['hour'] - 23, $dateParts['minute'] - 59, $dateParts['second'] - 59);

        return $isValidDate && $lowestTimePart >= 0 && $highestOverflow <= 0;
    }


    /**
     * Runs preg_replace() and returns the subject unchanged on a PCRE error, which preg_replace() reports as
     * null.
     *
     * Only a PHP setting such as a tiny pcre.backtrack_limit makes these patterns fail. The step is then
     * skipped, so the text is kept instead of lost.
     *
     * @param list<non-empty-string>|non-empty-string $pattern The regular expression or expressions.
     * @param list<string>|string $replacement The replacement for each pattern.
     * @param string $subject The string to search and replace in.
     *
     * @return string The replaced string, or the subject when preg_replace() fails.
     *
     * @psalm-impure preg_replace() sets the global PCRE error state read by preg_last_error().
     */
    private static function regexReplace(array|string $pattern, array|string $replacement, string $subject): string
    {
        return preg_replace($pattern, $replacement, $subject) ?? $subject;
    }
}
