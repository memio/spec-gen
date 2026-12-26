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

namespace Memio\SpecGen\GenerateNamedConstructor;

use Memio\Model\Argument;
use Memio\Model\File;
use Memio\Model\Method;
use Memio\Model\Objekt;
use Memio\SpecGen\CommandBus\Command;
use Memio\SpecGen\CommandBus\CommandHandler;
use Memio\SpecGen\GenerateMethod\GeneratedMethod;
use Memio\SpecGen\Marshaller\Service\ClassImporter;
use Memio\SpecGen\Marshaller\Service\ClassParser;
use Memio\SpecGen\Marshaller\VariableArgumentMarshaller;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class GenerateNamedConstructorHandler implements CommandHandler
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
        return $command instanceof GenerateNamedConstructor;
    }

    public function handle(Command $command): void
    {
        if (null !== $this->classParser->parse($command->fileName)?->getMethod($command->methodName)) {
            return;
        }
        $method = (new Method($command->methodName))
            ->makeStatic()
            ->setReturnType('self')
        ;
        $file = (new File($command->fileName))
            ->setStructure((new Objekt($command->fullyQualifiedName))->addMethod($method))
        ;
        $arguments = $this->variableArgumentMarshaller->marshal($command->arguments, $command->specFileName, $command->methodName);
        foreach ($arguments as $argument) {
            $argument->type = $this->classImporter->importType($file, $argument->type);
            $method->addArgument($argument);
        }
        $method->setBody($this->generateBody($command->fullyQualifiedName, $arguments));
        $this->eventDispatcher->dispatch(new GeneratedMethod($file), GeneratedMethod::EVENT_NAME);
    }

    /**
     * @param Argument[] $arguments
     */
    private function generateBody(string $class, array $arguments): string
    {
        if (!method_exists($class, '__construct')) {
            // phpspec then offers to generate a private constructor, without arguments
            return '        return new self();';
        }
        $constructor = new \ReflectionMethod($class, '__construct');
        $count = count($arguments);
        if ($count < $constructor->getNumberOfRequiredParameters() || $count > $constructor->getNumberOfParameters()) {
            return "        throw new \\BadMethodCallException('Mismatch between the number of arguments of the factory method and constructor');";
        }
        $variables = array_map(static fn (Argument $argument): string => '$'.$argument->name, $arguments);

        return '        return new self('.implode(', ', $variables).');';
    }
}
