<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Phan;

use Override;
use Phan\PluginV3;
use Phan\PluginV3\PostAnalyzeNodeCapability;

/**
 * Marks PHPUnit test classes as referenced for Phan's dead code detection.
 *
 * The bundled PHPUnitNotDeadCodePlugin adds that reference with the class's own context, and
 * Clazz::addReference() discards every reference made from inside the class, so each test class
 * is still reported as PhanUnreferencedClass. This plugin adds the same reference as a plain file
 * reference, which Phan keeps. It changes nothing else.
 *
 * @internal
 */
final class PHPUnitTestClassReferencePlugin extends PluginV3 implements PostAnalyzeNodeCapability
{
    /**
     * Names the visitor that Phan runs on every class node.
     *
     * @psalm-pure
     */
    #[Override]
    public static function getPostAnalyzeNodeVisitorClassName(): string
    {
        return PHPUnitTestClassReferenceVisitor::class;
    }
}
