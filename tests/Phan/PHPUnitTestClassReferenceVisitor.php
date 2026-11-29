<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Phan;

use Override;
use Phan\Exception\CodeBaseException;
use Phan\Language\FileRef;
use Phan\PluginV3\PluginAwarePostAnalysisVisitor;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;
use function in_array;
use function strval;

/**
 * Adds a plain file reference to every PHPUnit test class and to its #[Test] methods.
 *
 * PHPUnitNotDeadCodePlugin recognises test methods only by a "test" name prefix or an @test tag,
 * so methods marked with the #[Test] attribute need the reference from here as well.
 *
 * @internal
 */
final class PHPUnitTestClassReferenceVisitor extends PluginAwarePostAnalysisVisitor
{
    /**
     * Adds the references when the visited class is a PHPUnit test case.
     *
     * @param mixed $node The ast\Node of the class. The class comes from the context, so the node is unused,
     *                    and the type is widened to mixed so that no tool without ext-ast needs ast\Node.
     *
     * @unused-param $node
     *
     * @throws CodeBaseException When the visited class is missing from the code base.
     */
    #[Override]
    public function visitClass(mixed $node): void
    {
        $class = $this->context->getClassInScope($this->code_base);

        // shortcut: only direct subclasses of TestCase count; every test class here extends it directly.
        $ancestors = array_map(strval(...), $class->getAncestorFQSENList());
        if (!in_array('\\' . TestCase::class, $ancestors, strict: true)) {
            return;
        }

        $reference = new FileRef()->withFile($this->context->getFile())->withLineNumberStart(
            $this->context->getLineNumberStart(),
        );
        $class->addReference($reference);

        foreach ($class->getMethodMap($this->code_base) as $method) {
            foreach ($method->getAttributeList() as $attribute) {
                $attributeClass = (string) $attribute->getFQSEN();
                if ($attributeClass !== '\\' . Test::class) {
                    continue;
                }

                $method->addReference($reference);
            }
        }
    }
}
