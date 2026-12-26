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

namespace spec\Memio\SpecGen\GenerateMethod;

use Memio\SpecGen\CommandBus\CommandHandler;
use Memio\SpecGen\GenerateMethod\GeneratedMethod;
use Memio\SpecGen\GenerateMethod\GenerateMethod;
use Memio\SpecGen\Marshaller\Service\ClassImporter;
use Memio\SpecGen\Marshaller\Service\ClassParser;
use Memio\SpecGen\Marshaller\Service\DefaultValueGuesser;
use Memio\SpecGen\Marshaller\Service\ReturnTypeGuesser;
use Memio\SpecGen\Marshaller\VariableArgumentMarshaller;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class GenerateMethodHandlerSpec extends ObjectBehavior
{
    const FILE_NAME = 'src/Vendor/Project/MyClass.php';
    const CLASS_NAME = 'MyClass';
    const METHOD_NAME = 'myMethod';
    const SPEC_FILE_NAME = 'spec/Vendor/Project/MyClassSpec.php';

    function let(EventDispatcherInterface $eventDispatcher, VariableArgumentMarshaller $variableArgumentMarshaller, ReturnTypeGuesser $returnTypeGuesser): void
    {
        $this->beConstructedWith($eventDispatcher, $variableArgumentMarshaller, $returnTypeGuesser, new ClassImporter(), new ClassParser(), new DefaultValueGuesser());
    }

    function it_is_a_command_handler(): void
    {
        $this->shouldImplement(CommandHandler::class);
    }

    function it_supports_generate_method_commands(GenerateMethod $command): void
    {
        $this->supports($command)->shouldBe(true);
    }

    function it_builds_a_memio_method_model(
        EventDispatcherInterface $eventDispatcher,
        VariableArgumentMarshaller $variableArgumentMarshaller,
        ReturnTypeGuesser $returnTypeGuesser,
    ): void {
        $variableArguments = [];
        $command = new GenerateMethod(self::FILE_NAME, self::CLASS_NAME, self::METHOD_NAME, $variableArguments, self::SPEC_FILE_NAME);

        $variableArgumentMarshaller->marshal($variableArguments, self::SPEC_FILE_NAME, self::METHOD_NAME)->willReturn([]);
        $returnTypeGuesser->guess(self::SPEC_FILE_NAME, self::METHOD_NAME)->willReturn('Vendor\Project\User|null');
        $generatedMethod = Argument::that(static function (GeneratedMethod $generatedMethod): bool {
            $file = $generatedMethod->file;

            return 'Vendor\Project\User|null' === $file->structure->methods[0]->returnType
                && '        return null;' === $file->structure->methods[0]->body
                && 1 === count($file->fullyQualifiedNames)
                && 'Vendor\Project\User' === $file->fullyQualifiedNames[0]->fullyQualifiedName;
        });
        $eventDispatcher->dispatch(
            $generatedMethod,
            GeneratedMethod::EVENT_NAME,
        )->shouldBeCalled();

        $this->handle($command);
    }
}
