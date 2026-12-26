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

namespace spec\Memio\SpecGen;

use Memio\SpecGen\CommandBus\CommandBus;
use Memio\SpecGen\GenerateNamedConstructor\GenerateNamedConstructor;
use PhpSpec\CodeGenerator\Generator\Generator;
use PhpSpec\Locator\Resource;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;

class NamedConstructorGeneratorSpec extends ObjectBehavior
{
    function let(CommandBus $commandBus): void
    {
        $this->beConstructedWith($commandBus);
    }

    function it_is_a_generator(): void
    {
        $this->shouldImplement(Generator::class);
    }

    function it_only_supports_named_constructors(Resource $resource): void
    {
        $this->supports($resource, 'named_constructor', [])->shouldBe(true);
        $this->supports($resource, 'method', [])->shouldBe(false);
    }

    function it_asks_for_the_named_constructor_to_be_generated(CommandBus $commandBus, Resource $resource): void
    {
        $resource->getSrcFilename()->willReturn('src/MyClass.php');
        $resource->getSrcClassname()->willReturn('Vendor\Project\MyClass');
        $resource->getSpecFilename()->willReturn('spec/MyClassSpec.php');

        $commandBus->handle(Argument::that(static fn (GenerateNamedConstructor $command): bool => 'src/MyClass.php' === $command->fileName
            && 'Vendor\Project\MyClass' === $command->fullyQualifiedName
            && 'fromName' === $command->methodName
            && ['Nadia'] === $command->arguments
            && 'spec/MyClassSpec.php' === $command->specFileName))->shouldBeCalled();

        $this->generate($resource, ['name' => 'fromName', 'arguments' => ['Nadia']]);
    }
}
