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

use Memio\SpecGen\Fixtures\Types\WithConstructor;
use PhpSpec\Locator\Resource;
use tests\Memio\SpecGen\Build;
use tests\Memio\SpecGen\GeneratorTestCase;

class GenerateNamedConstructorTest extends GeneratorTestCase
{
    private $namedConstructorGenerator;

    protected function setUp(): void
    {
        $this->namedConstructorGenerator = Build::serviceContainer()->get('code_generator.generators.named_constructor');
    }

    /**
     * @test
     */
    public function it_type_hints_arguments_and_the_returned_value(): void
    {
        $filename = $this->getFixtureFilename();

        $this->namedConstructorGenerator->generate($this->getResource($filename, 'Vendor\Project\MyClass'), [
            'name' => 'fromRow',
            'arguments' => ['Nadia', 42, new \DateTime()],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_creates_the_object_with_the_arguments_of_the_constructor(): void
    {
        $filename = $this->getFixtureFilename();

        $this->namedConstructorGenerator->generate($this->getResource($filename, WithConstructor::class), [
            'name' => 'fromRow',
            'arguments' => ['Nadia', 42],
        ]);

        $this->assertExpectedCode($filename);
    }

    /**
     * @test
     */
    public function it_throws_an_exception_when_the_constructor_has_other_arguments(): void
    {
        $filename = $this->getFixtureFilename();

        $this->namedConstructorGenerator->generate($this->getResource($filename, WithConstructor::class), [
            'name' => 'fromHeaders',
            'arguments' => [['X-Name' => 'Nadia']],
        ]);

        $this->assertExpectedCode($filename);
    }

    private function getResource(string $filename, string $className): Resource
    {
        $resource = $this->prophesize(Resource::class);
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcClassname()->willReturn($className);
        $resource->getSpecFilename()->willReturn('spec/Vendor/Project/MyClassSpec.php');

        return $resource->reveal();
    }
}
