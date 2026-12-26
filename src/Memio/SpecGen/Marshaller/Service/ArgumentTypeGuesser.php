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
 * phpspec only gives the values of the call that it's missing a method for,
 * so we read from the specification if other examples pass `null`, or something else than `null`.
 */
class ArgumentTypeGuesser
{
    public function __construct(
        private readonly TypeGuesser $typeGuesser = new TypeGuesser(),
        private readonly SpecificationParser $specificationParser = new SpecificationParser(),
        private readonly ArgumentFinder $argumentFinder = new ArgumentFinder(),
        private readonly ValueTypeGuesser $valueTypeGuesser = new ValueTypeGuesser(),
    ) {
    }

    /**
     * @param array<int, mixed> $variables
     *
     * @return string[]
     */
    public function guess(array $variables, string $specFilename, string $methodName): array
    {
        $specTypes = [];
        $specification = $this->specificationParser->parse($specFilename);
        foreach ($this->argumentFinder->find($specification, $methodName) as [$arguments, $example]) {
            foreach ($arguments as $position => $value) {
                $specTypes[$position] = [
                    ...$specTypes[$position] ?? [],
                    ...$this->valueTypeGuesser->guess($value, $example, $specification),
                ];
            }
        }
        $types = [];
        foreach ($variables as $position => $variable) {
            $types[] = $this->guessOne($variable, $specTypes[$position] ?? []);
        }

        return $types;
    }

    /**
     * @param string[] $specTypes
     */
    private function guessOne(mixed $variable, array $specTypes): string
    {
        $type = $this->typeGuesser->guess($variable);
        if (null === $variable) {
            $types = array_map($this->typeGuesser->normalize(...), array_diff($specTypes, ['static']));

            return $this->valueTypeGuesser->combine([...$types, 'null']);
        }
        $isNullable = in_array('null', $specTypes, true) && ValueTypeGuesser::UNKNOWN !== $type;

        return $isNullable ? '?'.$type : $type;
    }
}
