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

class ReturnTypeGuesserSpec extends ObjectBehavior
{
    private string $specFilename = '';

    function letGo()
    {
        if (is_file($this->specFilename)) {
            unlink($this->specFilename);
        }
    }

    function it_guesses_from_a_string()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn('Arthur');
            PHP,
        ), 'myMethod')->shouldReturn('string');
    }

    function it_guesses_from_an_integer()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldBe(-42);
            PHP,
        ), 'myMethod')->shouldReturn('int');
    }

    function it_guesses_from_a_float()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldBeApproximately(1.5, 0.1);
            PHP,
        ), 'myMethod')->shouldReturn('float');
    }

    function it_guesses_from_a_boolean()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldBe(true);
            PHP,
        ), 'myMethod')->shouldReturn('bool');
    }

    function it_guesses_from_an_array()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldHaveCount(2);
            PHP,
        ), 'myMethod')->shouldReturn('array');
    }

    function it_guesses_from_a_type_matcher()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldBeString();
            PHP,
        ), 'myMethod')->shouldReturn('string');
    }

    function it_guesses_from_a_class_name()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldHaveType(User::class);
            PHP,
        ), 'myMethod')->shouldReturn('Vendor\Project\User');
    }

    function it_guesses_from_a_new_object()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldBeLike(new \DateTime('now'));
            PHP,
        ), 'myMethod')->shouldReturn('DateTime');
    }

    function it_guesses_from_a_collaborator()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn($user);
            PHP,
        ), 'myMethod')->shouldReturn('Vendor\Project\User');
    }

    function it_guesses_from_a_collaborator_from_let()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn($clock);
            PHP,
        ), 'myMethod')->shouldReturn('Vendor\Project\Clock');
    }

    function it_guesses_from_a_constant()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn(self::LIMIT);
            PHP,
        ), 'myMethod')->shouldReturn('int');
    }

    function it_guesses_from_a_variable()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $expected = ['a'];
            $this->myMethod()->shouldReturn($expected);
            PHP,
        ), 'myMethod')->shouldReturn('array');
    }

    function it_guesses_from_the_object_itself()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn($this);
            PHP,
        ), 'myMethod')->shouldReturn('static');
    }

    function it_guesses_from_a_value_put_in_a_variable()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $result = $this->myMethod();
            $result->shouldBe('Arthur');
            PHP,
        ), 'myMethod')->shouldReturn('string');
    }

    function it_guesses_from_an_object_whose_methods_are_called()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->getName()->shouldReturn('Arthur');
            PHP,
        ), 'myMethod')->shouldReturn('object');
    }

    function it_guesses_from_nothing()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod();
            PHP,
        ), 'myMethod')->shouldReturn('void');
    }

    function it_guesses_from_only_an_exception()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->shouldThrow(\Exception::class)->duringMyMethod();
            PHP,
        ), 'myMethod')->shouldReturn('void');
    }

    function it_guesses_from_something_unknown()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldNotReturn('Arthur');
            PHP,
        ), 'myMethod')->shouldReturn('mixed');
    }

    function it_guesses_from_only_null()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn(null);
            PHP,
        ), 'myMethod')->shouldReturn('mixed');
    }

    function it_makes_the_type_nullable_when_an_example_expects_null()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn($user);
            PHP,
            <<<'PHP'
            $this->myMethod()->shouldReturn(null);
            PHP,
        ), 'myMethod')->shouldReturn('?Vendor\Project\User');
    }

    function it_makes_a_union_when_examples_disagree()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn('Arthur');
            PHP,
            <<<'PHP'
            $this->myMethod()->shouldReturn(42);
            PHP,
            <<<'PHP'
            $this->myMethod()->shouldReturn(null);
            PHP,
        ), 'myMethod')->shouldReturn('string|int|null');
    }

    function it_ignores_examples_without_expectation_when_others_have_some()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod();
            PHP,
            <<<'PHP'
            $this->myMethod()->shouldReturn('Arthur');
            PHP,
        ), 'myMethod')->shouldReturn('string');
    }

    function it_avoids_types_already_included_in_others()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->myMethod()->shouldReturn([]);
            PHP,
            <<<'PHP'
            $this->myMethod()->shouldIterateAs([]);
            PHP,
            <<<'PHP'
            $this->myMethod()->shouldReturn($user);
            PHP,
            <<<'PHP'
            $this->myMethod()->getName();
            PHP,
        ), 'myMethod')->shouldReturn('iterable|object');
    }

    function it_respects_the_return_type_of_magic_methods()
    {
        $this->guess($this->specificationWith(
            <<<'PHP'
            $this->__toString();
            PHP,
        ), '__toString')->shouldReturn('string');
    }

    function it_cannot_guess_from_a_missing_specification()
    {
        $this->guess('/tmp/does_not_exist.php', 'myMethod')->shouldReturn('mixed');
    }

    function it_cannot_guess_from_an_invalid_specification()
    {
        $this->guess($this->specificationWith('$this->('), 'myMethod')->shouldReturn('mixed');
    }

    private function specificationWith(string ...$examples): string
    {
        $methods = '';
        foreach ($examples as $index => $example) {
            $methods .= "    function it_is_example_{$index}(User \$user, \$clock)\n    {\n{$example}\n    }\n";
        }
        $this->specFilename = tempnam(sys_get_temp_dir(), 'spec-gen');
        file_put_contents($this->specFilename, <<<PHP
            <?php

            namespace spec\\Vendor\\Project;

            use Vendor\\Project\\Clock;
            use Vendor\\Project\\User;

            class MyClassSpec extends \\PhpSpec\\ObjectBehavior
            {
                const LIMIT = 10;

                function let(Clock \$clock)
                {
                }

            {$methods}
            }
            PHP);

        return $this->specFilename;
    }
}
