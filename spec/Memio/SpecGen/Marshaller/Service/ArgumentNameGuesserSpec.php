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

class ArgumentNameGuesserSpec extends ObjectBehavior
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

    function it_uses_the_names_of_constants_and_variables(): void
    {
        $this->givenExample('$this->check(self::ENCRYPTED_COOKIE, $userName, $snake_case, static::pascalCase);');

        $this->guess($this->filename, 'check')->shouldBe(['encryptedCookie', 'userName', 'snakeCase', 'pascalCase']);
    }

    function it_skips_the_values_that_have_no_name(): void
    {
        $this->givenExample('$this->check("a3f5", self::NAME, 42, User::class, User::STATUS, $this);');

        $this->guess($this->filename, 'check')->shouldBe([1 => 'name']);
    }

    function it_skips_the_names_that_php_refuses(): void
    {
        $this->givenExample('$this->check(self::THIS, self::_2FA, self::_);');

        $this->guess($this->filename, 'check')->shouldBe([]);
    }

    function it_uses_the_most_frequent_name(): void
    {
        $this->givenExample('$this->check($first); $this->check($cookie); $this->check(self::COOKIE);');

        $this->guess($this->filename, 'check')->shouldBe(['cookie']);
    }

    function it_prefers_names_that_are_not_a_special_case(): void
    {
        $this->givenExample('$this->check(self::INVALID_COOKIE); $this->check($unknownCookie); $this->check($unknownCookie); $this->check($notes);');

        $this->guess($this->filename, 'check')->shouldBe(['notes']);
    }

    function it_removes_the_special_case_when_there_are_no_other_names(): void
    {
        $this->givenExample('$this->check(self::INVALID_COOKIE);');

        $this->guess($this->filename, 'check')->shouldBe(['cookie']);
    }

    function it_removes_many_words(): void
    {
        $this->givenExample('$this->check(self::NON_EXISTING_ID, self::NULL_ASSET, self::VALID_VALUE);');

        $this->guess($this->filename, 'check')->shouldBe(['id', 'asset', 'value']);
    }

    function it_keeps_words_that_are_the_whole_name_or_have_another_meaning(): void
    {
        $this->givenExample('$this->check(self::INVALID, $validUntil, $valid, self::NULL_2, self::VALIDITY);');

        $this->guess($this->filename, 'check')->shouldBe(['invalid', 'validUntil', 'valid', 'null2', 'validity']);
    }

    function it_keeps_words_that_tell_arguments_apart(): void
    {
        $this->givenExample('$this->check($id, $otherId);');

        $this->guess($this->filename, 'check')->shouldBe(['id', 'otherId']);
    }

    function it_removes_levels_when_examples_use_different_ones(): void
    {
        $this->givenExample('$this->check(self::LOW_PRIORITY, $highScore); $this->check(self::HIGH_PRIORITY, $highScore);');

        $this->guess($this->filename, 'check')->shouldBe(['priority', 'highScore']);
    }

    function it_reads_the_arguments_of_methods_that_throw_exceptions(): void
    {
        $this->givenExample('$this->shouldThrow($e)->during("check", [self::COOKIE]); $this->shouldThrow($e)->duringCheck(self::COOKIE, $age);');

        $this->guess($this->filename, 'check')->shouldBe(['cookie', 'age']);
    }

    function it_reads_the_arguments_of_constructors(): void
    {
        $this->givenExample('$this->beConstructedWith(self::BASE_URL);');

        $this->guess($this->filename, '__construct')->shouldBe(['baseUrl']);
    }

    function it_reads_the_arguments_of_named_constructors(): void
    {
        $this->givenExample('$this->beConstructedThrough("fromRow", [$row]); $this->beConstructedFromRow($row, $id); $this->beConstructedThroughFromRow($row, $id, $age);');

        $this->guess($this->filename, 'fromRow')->shouldBe(['row', 'id', 'age']);
    }

    function it_ignores_other_methods_and_objects(): void
    {
        $this->givenExample('$this->open($path); $other->check($cookie); $this->check(...$cookies); $this->check(...);');

        $this->guess($this->filename, 'check')->shouldBe([]);
    }

    function it_guesses_nothing_without_a_valid_specification(): void
    {
        $this->guess('/does/not/exist.php', 'check')->shouldBe([]);
        file_put_contents($this->filename, '<?php class {');
        $this->guess($this->filename, 'check')->shouldBe([]);
    }

    private function givenExample(string $code): void
    {
        file_put_contents($this->filename, '<?php class MyClassSpec { function it_works() { '.$code.' } }');
    }
}
