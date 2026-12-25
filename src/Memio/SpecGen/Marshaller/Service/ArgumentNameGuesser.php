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
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;
use PhpParser\NodeFinder;

/**
 * phpspec only gives the values of the arguments,
 * so we read their names from the specification: what do its examples pass to the method?
 *
 * + `$this->check(self::ENCRYPTED_COOKIE)`: `encryptedCookie`
 * + `$this->check($encryptedCookie)`: `encryptedCookie`
 * + `$this->check('a3f5')`: we can't tell
 *
 * When examples disagree, it's the most frequent name,
 * and names like `INVALID_COOKIE` are only used if there are no other ones.
 */
class ArgumentNameGuesser
{
    /** First words of names that describe a special case, rather than the argument */
    private const SPECIAL_CASES = [
        'another',
        'bad',
        'empty',
        'incorrect',
        'inexistent',
        'invalid',
        'malformed',
        'missing',
        'no',
        'non',
        'nonexistent',
        'not',
        'other',
        'unknown',
        'unsupported',
        'wrong',
    ];

    public function __construct(
        private readonly SpecificationParser $specificationParser = new SpecificationParser(),
    ) {
    }

    /**
     * @return array<int, string> names indexed by the position of the argument, without the ones we can't tell
     */
    public function guess(string $specFilename, string $methodName): array
    {
        $specification = $this->specificationParser->parse($specFilename);
        if (null === $specification) {
            return [];
        }
        $counts = [];
        $calls = (new NodeFinder())->findInstanceOf($specification->getMethods(), Expr\MethodCall::class);
        foreach ($calls as $call) {
            foreach ($this->findArguments($call, strtolower($methodName)) as $position => $value) {
                $name = $this->findName($value);
                if (null !== $name) {
                    $counts[$position][$name] = ($counts[$position][$name] ?? 0) + 1;
                }
            }
        }

        return array_map($this->choose(...), $counts);
    }

    /**
     * @return Expr[] what the call passes to the method, empty if it calls another one
     */
    private function findArguments(Expr\MethodCall $call, string $methodName): array
    {
        if (!$call->name instanceof Node\Identifier || $call->isFirstClassCallable()) {
            return [];
        }
        $name = $call->name->toLowerString();
        $arguments = $call->getArgs();
        // `during('check', [$cookie])` and `beConstructedThrough('fromRow', [$row])`
        if (in_array($name, ['during', 'beconstructedthrough'], true)) {
            $calledMethod = $arguments[0]->value ?? null;
            $list = $arguments[1]->value ?? null;
            $isCalled = $calledMethod instanceof Scalar\String_
                && $methodName === strtolower($calledMethod->value)
                && $list instanceof Expr\Array_;

            return $isCalled ? $this->findValues($list->items) : [];
        }
        $isOnObject = $call->var instanceof Expr\Variable && 'this' === $call->var->name;
        $names = $isOnObject
            ? [$methodName, 'beconstructed'.$methodName, 'beconstructedthrough'.$methodName]
            : ['during'.$methodName];
        if ($isOnObject && '__construct' === $methodName) {
            $names = ['beconstructedwith'];
        }

        return in_array($name, $names, true) ? $this->findValues($arguments) : [];
    }

    /**
     * @param array<Arg|Node|null> $items arguments, or items of an array
     *
     * @return Expr[]
     */
    private function findValues(array $items): array
    {
        $values = [];
        foreach ($items as $item) {
            // From there we can't tell the position of the arguments
            if (null === $item || $item->unpack || null !== ($item->name ?? $item->key ?? null)) {
                break;
            }
            $values[] = $item->value;
        }

        return $values;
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
        $usualNames = array_filter($counts, $this->isUsual(...), ARRAY_FILTER_USE_KEY);
        $candidates = [] === $usualNames ? $counts : $usualNames;

        return (string) array_search(max($candidates), $candidates, true);
    }

    private function isUsual(string $name): bool
    {
        $firstWord = strtolower((string) preg_replace('/(?<=.)[A-Z0-9].*$/', '', $name));

        return !in_array($firstWord, self::SPECIAL_CASES, true);
    }
}
