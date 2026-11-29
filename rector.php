<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Attribute\ExplicitAttributeNamedArgsRector;
use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\SetList;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;

// Rector bundles rector-phpunit in its own vendor tree, which language servers do not index,
// so PHPUnit sets and rules are referenced by path and by name instead of by class.
$phpunitSets = __DIR__ . '/vendor/rector/rector/vendor/rector/rector-phpunit/config/sets';

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/src', __DIR__ . '/tests'])
    ->withRules([
        SafeDeclareStrictTypesRector::class,
    ])
    // PHPUnit marks its attribute constructors @no-named-arguments, and PHPStan, Psalm and Mago
    // reject named arguments there, so this rule's output is invalid for the PHPUnit attributes.
    ->withSkip([ExplicitAttributeNamedArgsRector::class => [__DIR__ . '/tests']])
    // No argument: the sets follow the composer.json floor (8.4), so no 8.5+ syntax is emitted.
    ->withPhpSets()
    ->withSets([
        SetList::DEAD_CODE,
        SetList::CODE_QUALITY,
        SetList::CODING_STYLE,
        SetList::TYPE_DECLARATION,
        SetList::TYPE_DECLARATION_DOCBLOCKS,
        SetList::PRIVATIZATION,
        SetList::NAMED_ARGS,
        SetList::RECTOR_PRESET,
        "{$phpunitSets}/phpunit-code-quality.php",
        "{$phpunitSets}/phpunit-narrow-asserts.php",
    ])
    ->withComposerBased(phpunit: true)
    ->withAttributesSets(all: true)
    ->withTreatClassesAsFinal();
