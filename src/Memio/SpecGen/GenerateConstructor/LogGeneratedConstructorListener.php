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

namespace Memio\SpecGen\GenerateConstructor;

use Memio\Model\Argument;
use PhpSpec\IO\IO;

/**
 * As a developer using phpspec, I want to know when a constructor has been generated.
 *
 * Given a new constructor in my specification
 * When it has been generated
 * Then I should be notified
 */
class LogGeneratedConstructorListener
{
    public function __construct(
        private readonly IO $io,
    ) {
    }

    public function onGeneratedConstructor(
        GeneratedConstructor $generatedConstructor,
    ): void {
        $object = $generatedConstructor->file->structure;
        $className = $object->fullyQualifiedName->name;
        $constructor = $object->methods[0];
        $promotedArguments = array_filter(
            $constructor->arguments,
            static fn (Argument $argument): bool => $argument->isPromoted(),
        );
        $propertiesCount = count($object->properties) + count($promotedArguments);

        $propertiesWord = (1 === $propertiesCount ? 'property' : 'properties');
        $this->io->write(
            <<<OUTPUT

                  <info>Generated <value>$propertiesCount</value> $propertiesWord for <value>$className</value>, with its constructor</info>

                OUTPUT
        );
    }
}
