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

namespace spec\Memio\SpecGen\Marshaller\Service;

use Memio\SpecGen\Fixtures\Types\DeepImplementation;
use Memio\SpecGen\Fixtures\Types\DeepInterface;
use Memio\SpecGen\Fixtures\Types\NoParents;
use Memio\SpecGen\Fixtures\Types\SomeAndOtherImplementation;
use Memio\SpecGen\Fixtures\Types\SomeImplementation;
use Memio\SpecGen\Fixtures\Types\SomeInterface;
use Memio\SpecGen\Fixtures\Types\WithParents;
use PhpSpec\ObjectBehavior;

class TypeGuesserSpec extends ObjectBehavior
{
    function it_guesses_scalar_types(): void
    {
        $this->guess(42)->shouldBe('int');
        $this->guess(3.14)->shouldBe('float');
        $this->guess(true)->shouldBe('bool');
        $this->guess('Arthur')->shouldBe('string');
    }

    function it_guesses_strings_even_when_they_are_function_names(): void
    {
        $this->guess('end')->shouldBe('string');
    }

    function it_guesses_callables(): void
    {
        $this->guess(static fn () => 42)->shouldBe('callable');
    }

    function it_guesses_mixed_when_the_value_is_not_enough(): void
    {
        $this->guess(null)->shouldBe('mixed');
    }

    function it_guesses_objects_without_parents(): void
    {
        $this->guess(new NoParents())->shouldBe(NoParents::class);
    }

    function it_guesses_objects_with_parents(): void
    {
        $this->guess(new WithParents())->shouldBe(WithParents::class);
    }

    function it_guesses_implementations_of_an_interface(): void
    {
        $this->guess(new SomeImplementation())->shouldBe(SomeInterface::class);
    }

    function it_guesses_implementations_of_many_interfaces(): void
    {
        $this->guess(new SomeAndOtherImplementation())->shouldBe(SomeInterface::class);
    }

    function it_guesses_implementations_of_deep_interfaces(): void
    {
        $this->guess(new DeepImplementation())->shouldBe(DeepInterface::class);
    }

    function it_guesses_phpspec_doubles_of_objects_without_parents(NoParents $noParents): void
    {
        $this->guess($noParents)->shouldBe(NoParents::class);
    }

    function it_guesses_phpspec_doubles_of_objects_with_parents(WithParents $withParents): void
    {
        $this->guess($withParents)->shouldBe(WithParents::class);
    }

    function it_guesses_phpspec_doubles_of_implementations_of_an_interface(SomeImplementation $someImplementation): void
    {
        $this->guess($someImplementation)->shouldBe(SomeInterface::class);
    }

    function it_guesses_phpspec_doubles_of_implementations_of_many_interfaces(SomeAndOtherImplementation $someAndOtherImplementation): void
    {
        $this->guess($someAndOtherImplementation)->shouldBe(SomeInterface::class);
    }

    function it_guesses_phpspec_doubles_of_implementations_of_deep_interfaces(DeepImplementation $deepImplementation): void
    {
        $this->guess($deepImplementation)->shouldBe(DeepInterface::class);
    }
}
