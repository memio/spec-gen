<?php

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
use Memio\Model\FullyQualifiedName;
use Memio\Model\Method;
use Memio\Model\Objekt;
use Memio\Model\Type;
use Memio\SpecGen\CommandBus\Command;
use Memio\SpecGen\CommandBus\CommandHandler;
use Memio\SpecGen\Marshaller\Service\ReturnTypeGuesser;
use Memio\SpecGen\Marshaller\VariableArgumentMarshaller;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class GenerateMethodHandler implements CommandHandler
{
    private $eventDispatcher;
    private $variableArgumentMarshaller;
    private $returnTypeGuesser;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        VariableArgumentMarshaller $variableArgumentMarshaller,
        ReturnTypeGuesser $returnTypeGuesser
    ) {
        $this->eventDispatcher = $eventDispatcher;
        $this->variableArgumentMarshaller = $variableArgumentMarshaller;
        $this->returnTypeGuesser = $returnTypeGuesser;
    }

    public function supports(Command $command): bool
    {
        return $command instanceof GenerateMethod;
    }

    public function handle(Command $command): void
    {
        $method = new Method($command->methodName);
        $file = (new File($command->fileName))
            ->setStructure((new Objekt($command->fullyQualifiedName))
                ->addMethod($method)
            )
        ;
        $arguments = $this->variableArgumentMarshaller->marshal($command->arguments);
        foreach ($arguments as $argument) {
            $this->addUseStatements($file, $argument->type);
            $method->addArgument($argument);
        }
        $returnType = $this->returnTypeGuesser->guess($command->specFileName, $command->methodName);
        $this->addUseStatements($file, new Type($returnType));
        $method->setReturnType($returnType);
        $generatedMethod = new GeneratedMethod($file);
        $this->eventDispatcher->dispatch(
            $generatedMethod,
            GeneratedMethod::EVENT_NAME
        );
    }

    private function addUseStatements(File $file, Type $type): void
    {
        foreach ([] === $type->types ? [$type] : $type->types as $type) {
            if ($type->isObject()) {
                $file->addFullyQualifiedName(new FullyQualifiedName($type->getName()));
            }
        }
    }
}
