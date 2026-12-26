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

namespace tests\Memio\SpecGen\Generator;

use PhpSpec\Locator\Resource;
use tests\Memio\SpecGen\Build;
use tests\Memio\SpecGen\GeneratorTestCase;

class GenerateMethodTest extends GeneratorTestCase
{
    private const NAME_SPACE = 'Vendor\Project';
    private const CLASS_NAME = 'Vendor\Project\MyClass';

    private $methodGenerator;

    protected function setUp(): void
    {
        $this->methodGenerator = Build::serviceContainer()->get('code_generator.generators.method');
    }

    /**
     * @test
     */
    public function it_inserts_method_at_the_end_of_the_class(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_does_not_insert_a_method_twice(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_type_hints_arguments(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [
                new \DateTime(),
                [],
                'string',
            ],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_type_hints_the_returned_value(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_names_object_argument_after_their_type(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [
                new \DateTime(),
            ],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_prevents_methods_to_be_longer_than_120_characters(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [1, 2, 3, 4, 5, 6, 7, 8],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_prevents_methods_to_use_a_special_class_name(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => ['string', 1.1, 1, true],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_gives_an_alias_to_classes_with_the_same_name(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [
                new \DateTime(),
            ],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_names_arguments_after_the_ones_in_the_specification(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [
                'nope',
                0,
            ],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_type_hints_arguments_which_can_be_null(): void
    {
        $filename = $this->getFixtureFilename();

        $resource = $this->prophesize(Resource::class);
        $resource->getSpecFilename()->willReturn($this->getSpecFilename());
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn(self::NAME_SPACE);
        $resource->getSrcClassname()->willReturn(self::CLASS_NAME);

        $this->methodGenerator->generate($resource->reveal(), [
            'name' => 'myMethod',
            'arguments' => [
                'options',
                ['size' => 'S'],
                null,
            ],
        ]);

        $this->assertExpectedCode($filename);
    }
}
