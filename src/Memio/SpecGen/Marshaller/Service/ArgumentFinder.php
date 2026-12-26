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
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Finds what the examples of a specification pass to a method, a constructor or a named constructor.
 */
class ArgumentFinder
{
    /**
     * @return array<int, array{Expr[], Stmt\ClassMethod}> for each call, its arguments and the example it's in
     */
    public function find(?Stmt\Class_ $specification, string $methodName): array
    {
        $found = [];
        foreach ($this->findCalls($specification, $methodName) as [$items, $example]) {
            $found[] = [$this->findValues($items), $example];
        }

        return $found;
    }

    /**
     * @return int|null how many arguments all the calls have at least, null if we can't tell
     */
    public function countRequired(?Stmt\Class_ $specification, string $methodName): ?int
    {
        $counts = [];
        foreach ($this->findCalls($specification, $methodName) as [$items]) {
            // Otherwise there's an argument that we can't read, e.g. `...$arguments`
            if (count($items) === count($this->findValues($items))) {
                $counts[] = count($items);
            }
        }

        return [] === $counts ? null : min($counts);
    }

    /**
     * @return array<int, array{array<Arg|Node|null>, Stmt\ClassMethod}>
     */
    private function findCalls(?Stmt\Class_ $specification, string $methodName): array
    {
        $found = [];
        foreach ($specification?->getMethods() ?? [] as $example) {
            foreach ((new NodeFinder())->findInstanceOf($example, Expr\MethodCall::class) as $call) {
                $items = $this->findItems($call, strtolower($methodName));
                if (null !== $items) {
                    $found[] = [$items, $example];
                }
            }
        }

        return $found;
    }

    /**
     * @return array<Arg|Node|null>|null what the call passes to the method, null if we can't tell or if it calls another one
     */
    private function findItems(Expr\MethodCall $call, string $methodName): ?array
    {
        if (!$call->name instanceof Node\Identifier || $call->isFirstClassCallable()) {
            return null;
        }
        $name = $call->name->toLowerString();
        $arguments = $call->getArgs();
        // `during('check', [$cookie])` and `beConstructedThrough('fromRow', [$row])`
        if (in_array($name, ['during', 'beconstructedthrough'], true)) {
            $calledMethod = $arguments[0]->value ?? null;
            $isCalled = $calledMethod instanceof Scalar\String_ && $methodName === strtolower($calledMethod->value);
            if (!$isCalled) {
                return null;
            }
            $list = $arguments[1]->value ?? new Expr\Array_();

            return $list instanceof Expr\Array_ ? $list->items : null;
        }
        $isOnObject = $call->var instanceof Expr\Variable && 'this' === $call->var->name;
        $names = $isOnObject
            ? [$methodName, 'beconstructed'.$methodName, 'beconstructedthrough'.$methodName]
            : ['during'.$methodName];
        if ($isOnObject && '__construct' === $methodName) {
            $names = ['beconstructedwith'];
        }

        return in_array($name, $names, true) ? $arguments : null;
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
}
