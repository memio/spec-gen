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

use Memio\Model\File;
use Memio\Model\Method;
use Memio\Model\Objekt;
use Memio\Model\Property;
use Memio\SpecGen\CodeEditor\InsertConstructorHandler;
use Memio\SpecGen\CommandBus\Command;
use Memio\SpecGen\CommandBus\CommandHandler;
use Memio\SpecGen\Marshaller\Service\ClassImporter;
use Memio\SpecGen\Marshaller\Service\ClassParser;
use Memio\SpecGen\Marshaller\VariableArgumentMarshaller;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class GenerateConstructorHandler implements CommandHandler
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly VariableArgumentMarshaller $variableArgumentMarshaller,
        private readonly ClassImporter $classImporter,
        private readonly ClassParser $classParser,
    ) {
    }

    public function supports(Command $command): bool
    {
        return $command instanceof GenerateConstructor;
    }

    public function handle(Command $command): void
    {
        $hasConstructor = null !== $this->classParser->parse($command->fileName)?->getMethod('__construct');
        if ($hasConstructor && !$this->isPlaceholder($command->fileName)) {
            return;
        }
        $method = new Method($command->methodName);
        $object = (new Objekt($command->fullyQualifiedName))->addMethod($method);
        $file = (new File($command->fileName))->setStructure($object);
        $arguments = $this->variableArgumentMarshaller->marshal($command->arguments, $command->specFileName, $command->methodName);
        $assignments = [];
        foreach ($arguments as $argument) {
            $argument->type = $this->classImporter->importType($file, $argument->type);
            $method->addArgument($argument);
            $hasProperty = property_exists($command->fullyQualifiedName, $argument->name);
            if (!$hasProperty && !in_array('callable', explode('|', $argument->type->getName()), true)) {
                $argument->makePrivate()->makeReadonly();

                continue;
            }
            // PHP allows neither redeclaring a property by promoting it, nor properties of type `callable`
            if (!$hasProperty) {
                $object->addProperty((new Property($argument->name))->setType('mixed')->makeReadonly());
            }
            $assignments[] = '        $this->'.$argument->name.' = $'.$argument->name.';';
        }
        $method->setBody(implode("\n", $assignments));
        $generatedConstructor = new GeneratedConstructor($file);
        $this->eventDispatcher->dispatch(
            $generatedConstructor,
            GeneratedConstructor::EVENT_NAME,
        );
    }

    /**
     * With a named constructor, phpspec first generates a private constructor without arguments.
     */
    private function isPlaceholder(string $fileName): bool
    {
        return 1 === preg_match(InsertConstructorHandler::PLACEHOLDER, (string) file_get_contents($fileName));
    }
}
