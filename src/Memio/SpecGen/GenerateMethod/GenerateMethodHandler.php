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

use Memio\Model\File;
use Memio\Model\Method;
use Memio\Model\Objekt;
use Memio\Model\Type;
use Memio\SpecGen\CommandBus\Command;
use Memio\SpecGen\CommandBus\CommandHandler;
use Memio\SpecGen\Marshaller\Service\ClassImporter;
use Memio\SpecGen\Marshaller\Service\DefaultReturnGuesser;
use Memio\SpecGen\Marshaller\Service\ReturnTypeGuesser;
use Memio\SpecGen\Marshaller\VariableArgumentMarshaller;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class GenerateMethodHandler implements CommandHandler
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly VariableArgumentMarshaller $variableArgumentMarshaller,
        private readonly ReturnTypeGuesser $returnTypeGuesser,
        private readonly ClassImporter $classImporter,
        private readonly DefaultReturnGuesser $defaultReturnGuesser,
    ) {
    }

    public function supports(Command $command): bool
    {
        return $command instanceof GenerateMethod;
    }

    public function handle(Command $command): void
    {
        $method = new Method($command->methodName);
        $file = (new File($command->fileName))
            ->setStructure(
                (new Objekt($command->fullyQualifiedName))
                ->addMethod($method),
            )
        ;
        $arguments = $this->variableArgumentMarshaller->marshal($command->arguments, $command->specFileName, $command->methodName);
        foreach ($arguments as $argument) {
            $argument->type = new Type($this->classImporter->import($file, $argument->type->getName()));
            $method->addArgument($argument);
        }
        $returnType = $this->returnTypeGuesser->guess($command->specFileName, $command->methodName);
        $method->setReturnType($this->classImporter->import($file, $returnType));
        $defaultReturn = $this->defaultReturnGuesser->guess($returnType);
        if (null !== $defaultReturn) {
            $method->setBody('        return '.$defaultReturn.';');
        }
        $generatedMethod = new GeneratedMethod($file);
        $this->eventDispatcher->dispatch(
            $generatedMethod,
            GeneratedMethod::EVENT_NAME,
        );
    }
}
