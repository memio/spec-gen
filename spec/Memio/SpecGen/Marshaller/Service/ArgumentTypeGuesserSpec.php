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

use Memio\SpecGen\Fixtures\Types\NoParents;
use PhpSpec\ObjectBehavior;

class ArgumentTypeGuesserSpec extends ObjectBehavior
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

    function it_uses_the_values(): void
    {
        $this->givenExample('$this->check("Arthur", 42);');

        $this->guess(['Arthur', 42], $this->filename, 'check')->shouldBe(['string', 'int']);
    }

    function it_can_be_null_when_another_example_passes_null(): void
    {
        $this->givenExample('$this->check(["a"], new \DateTime()); $this->check(null, null);');

        $this->guess([['a'], new \DateTime()], $this->filename, 'check')->shouldBe(['?array', '?DateTimeInterface']);
    }

    function it_reads_the_type_in_other_examples_when_the_value_is_null(): void
    {
        $this->givenExample('$this->check(null, null, null); $this->check(["a"], new \DateTime(), $noParents);', '\\'.NoParents::class.' $noParents');

        $this->guess([null, null, null], $this->filename, 'check')->shouldBe(['?array', '?DateTimeInterface', '?'.NoParents::class]);
    }

    function it_reads_the_type_of_constants(): void
    {
        $this->givenExample('$this->check(self::NAME); $this->shouldThrow($e)->duringCheck(self::NOTHING);');

        $this->guess(['Arthur'], $this->filename, 'check')->shouldBe(['?string']);
        $this->guess([null], $this->filename, 'check')->shouldBe(['?string']);
    }

    function it_can_have_many_types_when_the_value_is_null(): void
    {
        $this->givenExample('$this->check(null); $this->check(42); $this->check("Arthur");');

        $this->guess([null], $this->filename, 'check')->shouldBe(['int|string|null']);
    }

    function it_has_all_the_types_that_examples_pass(): void
    {
        $this->givenExample('$this->check(0.5, 1, "a"); $this->check("a", 0.5, new \DateTime()); $this->check(null, 2, "b");');

        $this->guess([0.5, 1, 'a'], $this->filename, 'check')->shouldBe(['float|string|null', 'float', 'string|DateTimeInterface']);
    }

    function it_keeps_the_type_of_objects(): void
    {
        $this->givenExample('$this->check(new \DateTime()); $this->check(new \ArrayObject());');

        $this->guess([new \DateTime()], $this->filename, 'check')->shouldBe(['DateTimeInterface']);
    }

    function it_has_the_arguments_that_only_other_examples_pass(): void
    {
        $this->givenExample('$this->check("a"); $this->check("a", 42);');

        $this->guess(['a'], $this->filename, 'check')->shouldBe(['string', 'int']);
    }

    function it_reads_the_types_of_values_in_loops(): void
    {
        $this->givenExample('$this->check(5, 5); foreach (["", true] as $a) { $this->check($a, 5); } $values = [1.5, null]; foreach ($values as $b) { $this->check(5, $b); }');

        $this->guess([5, 5], $this->filename, 'check')->shouldBe(['int|string|bool', '?float']);
    }

    function it_is_mixed_when_the_values_of_a_loop_cannot_be_read(): void
    {
        $this->givenExample('$this->check(5, 5); foreach ($unknown as $a) { $this->check($a, 5); } foreach ([[1, 2]] as [$b, $c]) { $this->check(5, $c); }');

        $this->guess([5, 5], $this->filename, 'check')->shouldBe(['mixed', 'mixed']);
    }

    function it_is_mixed_when_there_is_nothing_else_than_null(): void
    {
        $this->givenExample('$this->check(null);');

        $this->guess([null], $this->filename, 'check')->shouldBe(['mixed']);
    }

    function it_only_uses_the_values_without_a_specification(): void
    {
        $this->guess(['Arthur', null], '/does/not/exist.php', 'check')->shouldBe(['string', 'mixed']);
    }

    private function givenExample(string $code, string $parameters = ''): void
    {
        file_put_contents($this->filename, '<?php class MyClassSpec { const NAME = "Arthur"; const NOTHING = null; function it_works('.$parameters.') { '.$code.' } }');
    }
}
