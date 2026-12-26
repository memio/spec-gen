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

namespace Memio\SpecGen\GenerateNamedConstructor;

use Memio\SpecGen\CommandBus\Command;

class GenerateNamedConstructor implements Command
{
    public function __construct(
        public readonly string $fileName,
        public readonly string $fullyQualifiedName,
        public readonly string $methodName,
        public readonly array $arguments,
        public readonly string $specFileName,
    ) {
    }
}
