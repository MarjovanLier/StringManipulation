# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

High-performance string manipulation library for PHP 8.4, 8.5 and 8.6 (8.4 is the syntax floor) with zero production dependencies. Single final class (`StringManipulation`) exposing static methods optimised with pre-computed character mappings for O(1) lookups via `strtr()`.

## Build & Test Commands

**Always use Docker** to ensure consistent PHP 8.4 + AST extension environment.

| Task | Docker | Local |
|------|--------|-------|
| Full pipeline | `docker-compose run --rm test-all` | `composer tests` |
| Pest tests | `docker-compose run --rm tests ./vendor/bin/pest` | `./vendor/bin/pest` |
| Single test | `docker-compose run --rm tests ./vendor/bin/pest --filter testName` | `./vendor/bin/pest --filter testName` |
| Code style check | `docker-compose run --rm test-code-style` | `composer test:code-style` |
| Code style fix | `docker-compose run --rm tests ./vendor/bin/pint` | `composer fix:code-style` |
| PHPStan | `docker-compose run --rm test-phpstan` | `composer test:phpstan` |
| Psalm | `docker-compose run --rm test-psalm` | `composer test:psalm` |
| Phan (needs ext-ast) | `docker-compose run --rm test-phan` | `composer test:phan` |
| Mago lint + analyse | `docker-compose run --rm test-mago` | `composer test:mago` |
| PHPMD | `docker-compose run --rm test-phpmd` | `composer test:phpmd` |
| Mutation testing | `docker-compose run --rm test-infection` | `composer test:infection` |
| Rector (dry-run) | `docker-compose run --rm test-rector` | `composer test:rector` |
| Linting | `docker-compose run --rm test-lint` | `composer test:lint` |
| Security check | `docker-compose run --rm test-security` | `composer test:vulnerabilities-check` |

**Run the full pipeline before committing**: `docker-compose run --rm test-all`

## Architecture

```
src/
├── StringManipulation.php    # Single final class, all public static methods
├── AccentNormalization.php   # @internal class: SEARCH_WORDS_MAPPING + ACCENT_MAPPING constants
└── UnicodeMappings.php       # @internal class: UTF8_ANSI2 constant
```

- **StringManipulation** reads two `@internal` final classes that only hold the pre-computed character mapping arrays (classes, not traits: Phan does not count a trait constant read through `self::` as a reference)
- All methods are static; the class is never instantiated
- Performance comes from `strtr()` with pre-computed array constants (hash table O(1) lookups) and single-pass algorithms
- The constant classes exist to keep the ~600 lines of mapping data separate from the ~400 lines of logic

### Public API (7 methods)

| Method | Purpose |
|--------|---------|
| `searchWords(?string)` | Normalise strings for database search (lowercase, remove accents/special chars) |
| `nameFix(?string)` | Standardise surnames (handles mc/mac prefixes, van/von/de particles, hyphens) |
| `removeAccents(string)` | Strip diacritics preserving case |
| `utf8Ansi(?string)` | Convert UTF-8 to ANSI equivalents |
| `isValidDate(string, string)` | Validate date string against format with logical checks |
| `strReplace(...)` | Typed wrapper around `str_replace()` |
| `trim(string, string)` | Stricter trim |

## Static Analysis Levels

Every analyser runs at its strictest setting over `src/` and `tests/`, with no suppressions, baselines or ignore lists. The config files hold the detail and the reason for each cross-tool choice: `phpstan.neon`, `psalm.xml`, `.phan/config.php`, `mago.toml`, `phpmd.xml`, `rector.php`, `pint.json`. Fix a finding in code; never silence it.

## Code Conventions

- `declare(strict_types=1)` on every file
- Final classes, static methods
- Typed constants: `private const array NAME = []`
- Comprehensive docblocks with `@param`, `@return`, `@example` on public methods
- `#[\SensitiveParameter]` attribute on parameters containing personal data
- Code style: Laravel Pint, the single formatter: the `per` preset (latest PER Coding Style, 3.0) plus `@PER-CS:risky` and function, constant and class imports
- South African English in documentation (organisation, colour, centre)

## Test Organisation

Tests live in `tests/Unit/` as final PHPUnit classes with `public static` test methods, `self::assert*()` calls and `#[TestWith]` data; Pest is only the runner. Phan rejects non-static test methods, Pest forbids static closures, and PHPStan's PHPUnit extension misreports static methods fed by `#[DataProvider]`, so this is the one shape every tool accepts. `tests/Unit/TrimTest.php` is the reference.

Tests are split by method and concern: `NameFixTest`, `NameFixEdgeCasesTest`, `NameFixNegativeFlowTest`, `NameFixSpecialCharactersTest`, etc. Bug regressions get dedicated test files (e.g., `ArrayCombineValidationBugFixTest`, `UppercaseAccentMappingBugFixTest`).

`tests/Golden/fixtures/*.json` holds one golden file per unit test class: every library call each test and `#[TestWith]` row makes, with its arguments and result. The Rust port `MarjovanLier/stringmanipulation-rs` replays a copy of the same files in its `tests/golden`. `GoldenFileTest` replays every call and fails when a unit test or row has no case, so add or change the golden case in the same change as the unit test. The format is in the `GoldenFileTest` docblock.

The Rust port also runs mutation testing, Kani and Verus proofs, and fuzz tests. A case one of them finds that PHP can observe comes back here: a `#[TestWith]` row at the end of the matching list (rows are numbered by their order, so a row in the middle renumbers the golden cases after it) and its golden case, with bytes as `{"bytes": hex}`. Then copy the fixtures to the Rust repo's `tests/golden`, so both ports check the case.

Mutation testing covers `src/StringManipulation.php` and must stay at 100% (`--min=100`). The mapping constants have no executable lines, so no mutant can run on them; `MappingTablesTest` and its golden file pin every entry instead. Tests that change PHP state (the default timezone) live in `tests/Environment/` and have no golden cases.

## CI

GitHub Actions runs the test matrix against PHP 8.4, 8.5 and 8.6 with vulnerability scanning (osv-scanner + `composer audit`).
