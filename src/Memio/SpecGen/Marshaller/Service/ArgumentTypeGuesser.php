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
 * so we read from the specification what the other examples pass.
 */
class ArgumentTypeGuesser
{
    private const SCALARS_AND_ARRAY = ['array', 'bool', 'float', 'int', 'string'];

    public function __construct(
        private readonly TypeGuesser $typeGuesser = new TypeGuesser(),
        private readonly ClassParser $classParser = new ClassParser(),
        private readonly ArgumentFinder $argumentFinder = new ArgumentFinder(),
        private readonly ValueTypeGuesser $valueTypeGuesser = new ValueTypeGuesser(),
    ) {
    }

    /**
     * @param array<int, mixed> $variables
     *
     * @return string[] can have more types than variables, when other examples pass more arguments
     */
    public function guess(array $variables, string $specFilename, string $methodName): array
    {
        $specTypes = [];
        $specification = $this->classParser->parse($specFilename);
        foreach ($this->argumentFinder->find($specification, $methodName) as [$arguments, $example]) {
            foreach ($arguments as $position => $value) {
                $specTypes[$position] = [
                    ...$specTypes[$position] ?? [],
                    ...$this->valueTypeGuesser->guess($value, $example, $specification),
                ];
            }
        }
        $types = [];
        $count = max(count($variables), count($specTypes));
        for ($position = 0; $position < $count; ++$position) {
            $types[] = $this->guessOne($position < count($variables), $variables[$position] ?? null, $specTypes[$position] ?? []);
        }

        return $types;
    }

    /**
     * @param string[] $specTypes
     */
    private function guessOne(bool $hasValue, mixed $variable, array $specTypes): string
    {
        $specTypes = array_map($this->typeGuesser->normalize(...), array_diff($specTypes, ['static']));
        if (!$hasValue || null === $variable) {
            return $this->combine($hasValue ? [...$specTypes, 'null'] : $specTypes);
        }
        $type = $this->typeGuesser->guess($variable);
        if (ValueTypeGuesser::UNKNOWN === $type) {
            return $type;
        }
        // The value of an object tells more about its type than the specification does
        $compatibleTypes = match (true) {
            'callable' === $type => ['null'],
            is_object($variable) => ['null', ...self::SCALARS_AND_ARRAY],
            default => $specTypes,
        };

        return $this->combine([$type, ...array_intersect($specTypes, $compatibleTypes)]);
    }

    /**
     * @param string[] $types
     */
    private function combine(array $types): string
    {
        // PHP also accepts `int` for `float` arguments
        return $this->valueTypeGuesser->combine(in_array('float', $types, true) ? array_diff($types, ['int']) : $types);
    }
}
