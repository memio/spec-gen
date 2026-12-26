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

namespace spec\Memio\SpecGen\Marshaller;

use Memio\SpecGen\Marshaller\Service\ArgumentNameGuesser;
use Memio\SpecGen\Marshaller\Service\ArgumentTypeGuesser;
use Memio\SpecGen\Marshaller\Service\NameGuesser;
use PhpSpec\ObjectBehavior;
use PHPUnit\Framework\Assert;

class VariableArgumentMarshallerSpec extends ObjectBehavior
{
    const ARGUMENT_TYPE = 'DateTimeInterface';
    const ARGUMENT_NAME = 'dateTime';
    const SPEC_FILE_NAME = 'spec/Vendor/Project/MyClassSpec.php';
    const METHOD_NAME = 'myMethod';

    function let(NameGuesser $nameGuesser, ArgumentTypeGuesser $argumentTypeGuesser, ArgumentNameGuesser $argumentNameGuesser): void
    {
        $this->beConstructedWith($nameGuesser, $argumentTypeGuesser, $argumentNameGuesser);
        $argumentNameGuesser->guess(self::SPEC_FILE_NAME, self::METHOD_NAME)->willReturn(['name']);
    }

    function it_converts_array_of_variables_into_array_of_arguments(NameGuesser $nameGuesser, ArgumentTypeGuesser $argumentTypeGuesser): void
    {
        $variable = new \DateTime();
        $variables = [$variable];

        $argumentTypeGuesser->guess($variables, self::SPEC_FILE_NAME, self::METHOD_NAME)->willReturn([self::ARGUMENT_TYPE]);
        $nameGuesser->guess(self::ARGUMENT_TYPE)->willReturn(self::ARGUMENT_NAME);

        $arguments = $this->marshal($variables, self::SPEC_FILE_NAME, self::METHOD_NAME)->getWrappedObject();
        $argument = $arguments[0];
        Assert::assertSame(self::ARGUMENT_TYPE, $argument->type->name);
        Assert::assertSame(self::ARGUMENT_NAME, $argument->name);
    }

    function it_uses_the_names_from_the_specification_when_the_type_gives_none(NameGuesser $nameGuesser, ArgumentTypeGuesser $argumentTypeGuesser): void
    {
        $argumentTypeGuesser->guess(['Arthur', 42], self::SPEC_FILE_NAME, self::METHOD_NAME)->willReturn(['string', 'int']);
        $nameGuesser->guess('string')->willReturn('argument');
        $nameGuesser->guess('int')->willReturn('argument');

        $arguments = $this->marshal(['Arthur', 42], self::SPEC_FILE_NAME, self::METHOD_NAME)->getWrappedObject();
        Assert::assertSame('name', $arguments[0]->name);
        Assert::assertSame('argument', $arguments[1]->name);
    }
}
