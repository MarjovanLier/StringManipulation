<?php

declare(strict_types=1);

namespace MarjovanLier\StringManipulation\Tests\Phan;

// Phan loads a plugin by including a file that returns the plugin instance. The classes live in
// their own files, so this file only loads them and returns the instance.
require_once __DIR__ . '/PHPUnitTestClassReferenceVisitor.php';
require_once __DIR__ . '/PHPUnitTestClassReferencePlugin.php';

return new PHPUnitTestClassReferencePlugin();
