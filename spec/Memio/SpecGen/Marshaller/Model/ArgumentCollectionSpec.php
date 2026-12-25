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

namespace spec\Memio\SpecGen\Marshaller\Model;

use Memio\Model\Argument;
use PhpSpec\ObjectBehavior;
use PHPUnit\Framework\Assert;

class ArgumentCollectionSpec extends ObjectBehavior
{
    function it_can_have_arguments(): void
    {
        $this->add('string', 'argument');

        $arguments = $this->all()->getWrappedObject();
        $stringArgument = $arguments[0];
        Assert::assertInstanceOf(Argument::class, $stringArgument);
        Assert::assertSame('string', $stringArgument->type->name);
        Assert::assertSame('argument', $stringArgument->name);
    }

    function it_prevents_name_duplication(): void
    {
        $this->add('array', 'argument');
        $this->add('string', 'argument');

        $arguments = $this->all()->getWrappedObject();
        $firstArgument = $arguments[0];
        Assert::assertSame('argument1', $firstArgument->name);
        $secondArgument = $arguments[1];
        Assert::assertSame('argument2', $secondArgument->name);
    }

    function it_does_not_number_a_name_like_another_one(): void
    {
        $this->add('string', 'name');
        $this->add('string', 'name');
        $this->add('string', 'name1');

        $arguments = $this->all()->getWrappedObject();
        Assert::assertSame('name2', $arguments[0]->name);
        Assert::assertSame('name3', $arguments[1]->name);
        Assert::assertSame('name1', $arguments[2]->name);
    }
}
