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

use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * phpspec only gives the values of the arguments,
 * so we read their names from the specification: what do its examples pass to the method?
 *
 * + `$this->check(self::ENCRYPTED_COOKIE)`: `encryptedCookie`
 * + `$this->check($encryptedCookie)`: `encryptedCookie`
 * + `$this->check('a3f5')`: we can't tell
 *
 * When examples disagree, it's the most frequent name,
 * and names like `INVALID_COOKIE` are only used, without their first word, if there are no other ones.
 */
class ArgumentNameGuesser
{
    /** First words of names that describe a special case, rather than the argument */
    private const SPECIAL_CASES = [
        'another',
        'bad',
        'empty',
        'existent',
        'existing',
        'incorrect',
        'inexistent',
        'invalid',
        'malformed',
        'missing',
        'no',
        'non',
        'nonexistent',
        'not',
        'null',
        'other',
        'unknown',
        'unsupported',
        'wrong',
    ];

    /** First words that are part of the name, unless examples use different ones, e.g. `LOW_PRIORITY` and `HIGH_PRIORITY` */
    private const LEVELS = [
        'high',
        'higher',
        'highest',
        'low',
        'lower',
        'lowest',
        'medium',
    ];

    /** With those words, `valid` is part of the name, e.g. `$validUntil` */
    private const WORDS_AFTER_VALID = ['after', 'at', 'before', 'by', 'for', 'from', 'since', 'to', 'until'];

    public function __construct(
        private readonly ClassParser $classParser = new ClassParser(),
        private readonly ArgumentFinder $argumentFinder = new ArgumentFinder(),
    ) {
    }

    /**
     * @return array<int, string> names indexed by the position of the argument, without the ones we can't tell
     */
    public function guess(string $specFilename, string $methodName): array
    {
        $counts = [];
        foreach ($this->argumentFinder->find($this->classParser->parse($specFilename), $methodName) as [$arguments]) {
            foreach ($arguments as $position => $value) {
                $name = $this->findName($value);
                if (null !== $name) {
                    $counts[$position][$name] = ($counts[$position][$name] ?? 0) + 1;
                }
            }
        }

        $names = array_map($this->choose(...), $counts);
        $shortNames = array_map($this->removeSpecialCases(...), $names);
        foreach ($names as $position => $name) {
            // e.g. `$this->compare($id, $otherId)`
            $isAmbiguous = 1 < count(array_keys($shortNames, $shortNames[$position], true));
            $names[$position] = $isAmbiguous ? $name : $shortNames[$position];
        }

        return $names;
    }

    private function findName(Expr $value): ?string
    {
        $name = match (true) {
            $value instanceof Expr\Variable && is_string($value->name) => $value->name,
            $value instanceof Expr\ClassConstFetch
                && $value->class instanceof Node\Name
                && in_array($value->class->toLowerString(), ['self', 'static'], true)
                && $value->name instanceof Node\Identifier => $value->name->toString(),
            default => '',
        };
        if ($name === strtoupper($name)) {
            $name = strtolower($name);
        }
        $name = lcfirst(str_replace('_', '', ucwords($name, '_')));
        $isValid = 1 === preg_match('/^[a-z_\x80-\xff][a-z0-9_\x80-\xff]*$/i', $name);

        return $isValid && !in_array($name, ['this', 'class'], true) ? $name : null;
    }

    /**
     * @param array<string, int> $counts
     */
    private function choose(array $counts): string
    {
        $counts = $this->rename($counts, $this->removeValid(...));
        $counts = $this->rename($counts, fn (string $name): string => $this->removeLevel($name, array_map(strval(...), array_keys($counts))));
        $usualNames = array_filter($counts, fn (string $name): bool => !in_array($this->split($name)[0], self::SPECIAL_CASES, true), ARRAY_FILTER_USE_KEY);
        $candidates = [] === $usualNames ? $counts : $usualNames;

        return (string) array_search(max($candidates), $candidates, true);
    }

    /**
     * @param array<string, int>       $counts
     * @param callable(string): string $rename
     *
     * @return array<string, int>
     */
    private function rename(array $counts, callable $rename): array
    {
        $renamed = [];
        foreach ($counts as $name => $count) {
            $newName = $rename((string) $name);
            $renamed[$newName] = ($renamed[$newName] ?? 0) + $count;
        }

        return $renamed;
    }

    private function removeValid(string $name): string
    {
        [$firstWord, $rest] = $this->split($name);
        $isRemovable = 'valid' === $firstWord && null !== $rest && !in_array($this->split($rest)[0], self::WORDS_AFTER_VALID, true);

        return $isRemovable ? $rest : $name;
    }

    /**
     * @param string[] $names
     */
    private function removeLevel(string $name, array $names): string
    {
        [$firstWord, $rest] = $this->split($name);
        if (null === $rest || !in_array($firstWord, self::LEVELS, true)) {
            return $name;
        }
        foreach ($names as $otherName) {
            [$otherFirstWord, $otherRest] = $this->split($otherName);
            $hasOtherLevel = $otherName !== $name && $otherRest === $rest && in_array($otherFirstWord, self::LEVELS, true);
            if ($otherName === $rest || $hasOtherLevel) {
                return $rest;
            }
        }

        return $name;
    }

    private function removeSpecialCases(string $name): string
    {
        [$firstWord, $rest] = $this->split($name);
        while (null !== $rest && in_array($firstWord, self::SPECIAL_CASES, true)) {
            $name = $rest;
            [$firstWord, $rest] = $this->split($name);
        }

        return $name;
    }

    /**
     * @return array{string, string|null} the first word, and the name without it if PHP accepts it
     */
    private function split(string $name): array
    {
        if (1 !== preg_match('/^(.[^A-Z0-9]*)(.*)$/s', $name, $matches)) {
            return [$name, null];
        }
        $rest = lcfirst($matches[2]);
        $isValid = 1 === preg_match('/^[a-z_\x80-\xff]/i', $rest) && 'this' !== $rest;

        return [strtolower($matches[1]), $isValid ? $rest : null];
    }
}
