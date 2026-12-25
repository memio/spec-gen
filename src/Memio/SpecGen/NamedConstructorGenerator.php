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

namespace Memio\SpecGen;

use Memio\SpecGen\CommandBus\CommandBus;
use Memio\SpecGen\GenerateNamedConstructor\GenerateNamedConstructor;
use PhpSpec\CodeGenerator\Generator\Generator;
use PhpSpec\Locator\Resource;

/**
 * When phpspec finds an undefined named constructor (`beConstructedThrough()`) in a specification,
 * it calls this generator.
 */
class NamedConstructorGenerator implements Generator
{
    public function __construct(
        private readonly CommandBus $commandBus,
    ) {
    }

    public function supports(Resource $resource, string $generation, array $data): bool
    {
        return 'named_constructor' === $generation;
    }

    public function generate(Resource $resource, array $data = []): void
    {
        $this->commandBus->handle(new GenerateNamedConstructor(
            $resource->getSrcFilename(),
            $resource->getSrcClassName(),
            $data['name'],
            $data['arguments'],
            $resource->getSpecFilename(),
        ));
    }

    public function getPriority(): int
    {
        return 0;
    }
}
