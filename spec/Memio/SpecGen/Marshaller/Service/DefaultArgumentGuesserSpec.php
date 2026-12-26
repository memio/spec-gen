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

class DefaultArgumentGuesserSpec extends ObjectBehavior
{
    private string $filename = '';

    function let(): void
    {
        $this->filename = (string) tempnam(sys_get_temp_dir(), 'spec-gen');
    }

    function letGo(): void
    {
        unlink($this->filename);
    }

    function it_has_no_default_value_when_all_examples_pass_the_arguments(): void
    {
        $this->givenExample('$this->check("a", 42); $this->check("b", 23);');

        $this->guess(['string', 'int'], $this->filename, 'check')->shouldBe([['string', null], ['int', null]]);
    }

    function it_has_default_values_for_the_arguments_that_some_examples_leave_out(): void
    {
        $this->givenExample('$this->check("a"); $this->check("a", 42, [], $user);');

        $this->guess(['string', 'int', 'array', 'User'], $this->filename, 'check')->shouldBe([
            ['string', null],
            ['int', '0'],
            ['array', '[]'],
            ['?User', 'null'],
        ]);
    }

    function it_ignores_the_calls_with_arguments_it_cannot_read(): void
    {
        $this->givenExample('$this->check(...$arguments); $this->check("a", 42);');

        $this->guess(['string', 'int'], $this->filename, 'check')->shouldBe([['string', null], ['int', null]]);
    }

    function it_has_no_default_value_without_a_specification(): void
    {
        $this->guess(['string'], '/does/not/exist.php', 'check')->shouldBe([['string', null]]);
    }

    private function givenExample(string $code, string $parameters = ''): void
    {
        file_put_contents($this->filename, '<?php class MyClassSpec { const NAME = "Arthur"; const NOTHING = null; function it_works('.$parameters.') { '.$code.' } }');
    }
}
