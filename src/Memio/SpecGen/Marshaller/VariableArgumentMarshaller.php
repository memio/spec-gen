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

namespace Memio\SpecGen\Marshaller;

use Memio\SpecGen\Marshaller\Model\ArgumentCollection;
use Memio\SpecGen\Marshaller\Service\ArgumentNameGuesser;
use Memio\SpecGen\Marshaller\Service\ArgumentTypeGuesser;
use Memio\SpecGen\Marshaller\Service\DefaultArgumentGuesser;
use Memio\SpecGen\Marshaller\Service\NameGuesser;

class VariableArgumentMarshaller
{
    public function __construct(
        private readonly NameGuesser $nameGuesser,
        private readonly ArgumentTypeGuesser $argumentTypeGuesser,
        private readonly ArgumentNameGuesser $argumentNameGuesser,
        private readonly DefaultArgumentGuesser $defaultArgumentGuesser = new DefaultArgumentGuesser(),
    ) {
    }

    public function marshal(array $variables, string $specFilename, string $methodName): array
    {
        $specNames = $this->argumentNameGuesser->guess($specFilename, $methodName);
        $argumentCollection = new ArgumentCollection();
        $types = $this->argumentTypeGuesser->guess(array_values($variables), $specFilename, $methodName);
        $defaults = $this->defaultArgumentGuesser->guess($types, $specFilename, $methodName);
        foreach ($defaults as $position => [$type, $defaultValue]) {
            $name = $this->nameGuesser->guess($type);
            if (NameGuesser::GENERIC_NAME === $name) {
                $name = $specNames[$position] ?? $name;
            }
            $argumentCollection->add($type, $name, $defaultValue);
        }

        return $argumentCollection->all();
    }
}
