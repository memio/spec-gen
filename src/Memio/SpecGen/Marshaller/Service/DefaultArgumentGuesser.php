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

namespace Memio\SpecGen\Marshaller\Service;

/**
 * The arguments that some examples leave out need a default value.
 */
class DefaultArgumentGuesser
{
    public function __construct(
        private readonly ClassParser $classParser = new ClassParser(),
        private readonly ArgumentFinder $argumentFinder = new ArgumentFinder(),
        private readonly DefaultValueGuesser $defaultValueGuesser = new DefaultValueGuesser(),
    ) {
    }

    /**
     * @param string[] $types
     *
     * @return array<int, array{string, string|null}> for each type, the one that allows the default value, and that value
     */
    public function guess(array $types, string $specFilename, string $methodName): array
    {
        $required = $this->argumentFinder->countRequired($this->classParser->parse($specFilename), $methodName) ?? count($types);
        $arguments = [];
        foreach ($types as $position => $type) {
            $arguments[] = $position < $required ? [$type, null] : $this->makeOptional($type);
        }

        return $arguments;
    }

    /**
     * @return array{string, string}
     */
    private function makeOptional(string $type): array
    {
        $value = $this->defaultValueGuesser->guess($type);
        if (null !== $value) {
            return [$type, $value];
        }

        return [str_contains($type, '|') ? $type.'|null' : '?'.$type, 'null'];
    }
}
