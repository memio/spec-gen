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

class GenerateClassTest extends GeneratorTestCase
{
    /**
     * @test
     */
    public function it_creates_a_class_with_strict_types(): void
    {
        $filename = __DIR__.'/../../../../fixtures/actual/GenerateClassTest/it_creates_a_class_with_strict_types.txt';
        if (file_exists($filename)) {
            unlink($filename);
        }

        $resource = $this->prophesize(Resource::class);
        $resource->getName()->willReturn('MyClass');
        $resource->getSrcFilename()->willReturn($filename);
        $resource->getSrcNamespace()->willReturn('Vendor\Project');
        $resource->getSrcClassname()->willReturn('Vendor\Project\MyClass');

        Build::serviceContainer()->get('code_generator.generators.class')->generate($resource->reveal(), []);

        $this->assertExpectedCode($filename);
    }
}
