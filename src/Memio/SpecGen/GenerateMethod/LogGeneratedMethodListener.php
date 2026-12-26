<?php

declare(strict_types=1);

/*
 * This file is part of the memio/spec-gen package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Memio\SpecGen\GenerateMethod;

use PhpSpec\IO\IO;

/**
 * As a developer using phpspec, I want to know when a method has been generated.
 *
 * Given a new method in my specification
 * When it has been generated
 * Then I should be notified
 */
class LogGeneratedMethodListener
{
    public function __construct(
        private readonly IO $io,
    ) {
    }

    public function onGeneratedMethod(GeneratedMethod $generatedMethod): void
    {
        $object = $generatedMethod->file->structure;
        $className = $object->fullyQualifiedName->name;
        $methods = $object->methods;
        $method = array_shift($methods); // $object should contain only one method, the generated one.
        $methodName = $method->name;

        $this->io->write(
            <<<OUTPUT

                  <info>Generated <value>$className#$methodName</value></info>

                OUTPUT
        );
    }
}
