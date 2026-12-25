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

use PhpSpec\ObjectBehavior;

class DefaultReturnGuesserSpec extends ObjectBehavior
{
    function it_returns_an_empty_value(): void
    {
        $this->guess('string')->shouldBe("''");
        $this->guess('int')->shouldBe('0');
        $this->guess('float')->shouldBe('0.0');
        $this->guess('bool')->shouldBe('false');
        $this->guess('array')->shouldBe('[]');
        $this->guess('iterable')->shouldBe('[]');
    }

    function it_returns_null_when_it_is_allowed(): void
    {
        $this->guess('mixed')->shouldBe('null');
        $this->guess('?Vendor\Project\User')->shouldBe('null');
        $this->guess('string|int|null')->shouldBe('null');
    }

    function it_returns_the_object_itself(): void
    {
        $this->guess('static')->shouldBe('$this');
    }

    function it_uses_the_first_type_that_has_an_empty_value(): void
    {
        $this->guess('Vendor\Project\User|bool')->shouldBe('false');
    }

    function it_returns_nothing_when_it_should_not_or_cannot(): void
    {
        $this->guess('void')->shouldBe(null);
        $this->guess('object')->shouldBe(null);
        $this->guess('callable')->shouldBe(null);
        $this->guess('Vendor\Project\User')->shouldBe(null);
    }
}
