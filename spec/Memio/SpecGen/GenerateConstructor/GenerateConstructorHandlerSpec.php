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

namespace spec\Memio\SpecGen\GenerateConstructor;

use Memio\Model\Argument as ArgumentModel;
use Memio\SpecGen\CommandBus\CommandHandler;
use Memio\SpecGen\Fixtures\Types\WithProperty;
use Memio\SpecGen\GenerateConstructor\GenerateConstructor;
use Memio\SpecGen\GenerateConstructor\GeneratedConstructor;
use Memio\SpecGen\Marshaller\Service\ClassImporter;
use Memio\SpecGen\Marshaller\Service\ClassParser;
use Memio\SpecGen\Marshaller\VariableArgumentMarshaller;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class GenerateConstructorHandlerSpec extends ObjectBehavior
{
    const FILE_NAME = 'src/Vendor/Project/MyClass.php';
    const CLASS_NAME = 'MyClass';
    const METHOD_NAME = 'myMethod';
    const SPEC_FILE_NAME = 'spec/Vendor/Project/MyClassSpec.php';

    function let(EventDispatcherInterface $eventDispatcher, VariableArgumentMarshaller $variableArgumentMarshaller): void
    {
        $this->beConstructedWith($eventDispatcher, $variableArgumentMarshaller, new ClassImporter(), new ClassParser());
    }

    function it_is_a_command_handler(): void
    {
        $this->shouldImplement(CommandHandler::class);
    }

    function it_supports_generate_method_commands(GenerateConstructor $command): void
    {
        $this->supports($command)->shouldBe(true);
    }

    function it_builds_a_memio_method_model(
        EventDispatcherInterface $eventDispatcher,
        VariableArgumentMarshaller $variableArgumentMarshaller,
    ): void {
        $variableArguments = [];
        $command = new GenerateConstructor(self::FILE_NAME, self::CLASS_NAME, self::METHOD_NAME, $variableArguments, self::SPEC_FILE_NAME);

        $variableArgumentMarshaller->marshal($variableArguments, self::SPEC_FILE_NAME, self::METHOD_NAME)->willReturn([]);
        $generatedConstructor = Argument::type(GeneratedConstructor::class);
        $eventDispatcher->dispatch(
            $generatedConstructor,
            GeneratedConstructor::EVENT_NAME,
        )->shouldBeCalled();

        $this->handle($command);
    }

    function it_promotes_arguments_to_private_readonly_properties(
        EventDispatcherInterface $eventDispatcher,
        VariableArgumentMarshaller $variableArgumentMarshaller,
    ): void {
        $command = new GenerateConstructor(self::FILE_NAME, self::CLASS_NAME, '__construct', ['Arthur'], self::SPEC_FILE_NAME);

        $variableArgumentMarshaller->marshal(['Arthur'], self::SPEC_FILE_NAME, '__construct')->willReturn([new ArgumentModel('string', 'argument')]);
        $eventDispatcher->dispatch(
            Argument::that(static function (GeneratedConstructor $generatedConstructor): bool {
                $object = $generatedConstructor->file->structure;
                $argument = $object->methods[0]->arguments[0];

                return [] === $object->properties
                    && 'private' === $argument->visibility
                    && $argument->isReadonly;
            }),
            GeneratedConstructor::EVENT_NAME,
        )->willReturnArgument(0)->shouldBeCalled();

        $this->handle($command);
    }

    function it_initializes_the_properties_that_the_class_already_has(
        EventDispatcherInterface $eventDispatcher,
        VariableArgumentMarshaller $variableArgumentMarshaller,
    ): void {
        $command = new GenerateConstructor(self::FILE_NAME, WithProperty::class, '__construct', ['Arthur', 42], self::SPEC_FILE_NAME);

        $variableArgumentMarshaller->marshal(['Arthur', 42], self::SPEC_FILE_NAME, '__construct')->willReturn([
            new ArgumentModel('string', 'argument1'),
            new ArgumentModel('int', 'argument2'),
        ]);
        $eventDispatcher->dispatch(
            Argument::that(static function (GeneratedConstructor $generatedConstructor): bool {
                $object = $generatedConstructor->file->structure;
                $method = $object->methods[0];

                return [] === $object->properties
                    && !$method->arguments[0]->isPromoted()
                    && $method->arguments[1]->isPromoted()
                    && '        $this->argument1 = $argument1;' === $method->body;
            }),
            GeneratedConstructor::EVENT_NAME,
        )->willReturnArgument(0)->shouldBeCalled();

        $this->handle($command);
    }
}
