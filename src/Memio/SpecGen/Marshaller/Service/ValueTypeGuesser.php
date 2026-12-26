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
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Reads the type of a value used in an example, without executing it.
 */
class ValueTypeGuesser
{
    public const UNKNOWN = 'mixed';

    /**
     * @return string[] empty if we can't tell
     */
    public function guess(Expr $value, Stmt\ClassMethod $example, Stmt\Class_ $specification): array
    {
        return match (true) {
            // `LNumber` and `DNumber` are the names of `Int_` and `Float_` in nikic/php-parser 4
            $value instanceof Scalar\Int_, $value instanceof Scalar\LNumber => ['int'],
            $value instanceof Scalar\Float_, $value instanceof Scalar\DNumber, $value instanceof Expr\Cast\Double => ['float'],
            $value instanceof Scalar\MagicConst\Line, $value instanceof Expr\Cast\Int_ => ['int'],
            $value instanceof Scalar, $value instanceof Expr\BinaryOp\Concat, $value instanceof Expr\Cast\String_ => ['string'],
            $value instanceof Expr\Array_, $value instanceof Expr\Cast\Array_ => ['array'],
            $value instanceof Expr\BooleanNot, $value instanceof Expr\Cast\Bool_ => ['bool'],
            $value instanceof Expr\Closure, $value instanceof Expr\ArrowFunction => ['Closure'],
            $value instanceof Expr\UnaryMinus => $this->guess($value->expr, $example, $specification),
            $value instanceof Expr\ConstFetch => match ($value->name->toLowerString()) {
                'true', 'false' => ['bool'],
                'null' => ['null'],
                default => $this->guessFromConstant($value->name->toString()),
            },
            $value instanceof Expr\New_ => $value->class instanceof Node\Name ? [$value->class->toString()] : [],
            $value instanceof Expr\ClassConstFetch => $this->guessFromClassConstant($value, $example, $specification),
            $value instanceof Expr\Variable && 'this' === $value->name => ['static'],
            $value instanceof Expr\Variable && is_string($value->name) => $this->guessFromVariable($value, $example, $specification),
            $value instanceof Expr\MethodCall
                && $value->name instanceof Node\Identifier
                && 'getwrappedobject' === $value->name->toLowerString() => $this->guess($value->var, $example, $specification),
            $value instanceof Expr\FuncCall && $value->name instanceof Node\Name => $this->guessFromFunction($value->name),
            default => [],
        };
    }

    /**
     * @return string[]
     */
    private function guessFromFunction(Node\Name $name): array
    {
        $function = $name->getLast();
        $type = function_exists($function) ? (new \ReflectionFunction($function))->getReturnType() : null;
        if ($type instanceof \ReflectionNamedType && !in_array($type->getName(), ['mixed', 'void', 'never'], true)) {
            return $type->allowsNull() ? [$type->getName(), 'null'] : [$type->getName()];
        }

        return [];
    }

    /**
     * @return string[]
     */
    private function guessFromVariable(Expr\Variable $variable, Stmt\ClassMethod $example, Stmt\Class_ $specification): array
    {
        $assignments = (new NodeFinder())->find($example, fn (Node $node): bool => $node instanceof Expr\Assign
            && $this->isVariable($node->var, $variable->name)
            && $node->getEndFilePos() < $variable->getStartFilePos());
        $loops = (new NodeFinder())->find($example, fn (Node $node): bool => $node instanceof Stmt\Foreach_
            && $this->isSetByLoop($variable->name, $node)
            && $node->getStartFilePos() < $variable->getStartFilePos()
            && $node->getEndFilePos() > $variable->getEndFilePos());
        $loop = end($loops);
        if ($loop instanceof Stmt\Foreach_ && ([] === $assignments || end($assignments)->getStartFilePos() < $loop->getStartFilePos())) {
            return $this->guessFromLoop($variable->name, $loop, $example, $specification);
        }
        if ([] !== $assignments) {
            return $this->guess(end($assignments)->expr, $example, $specification);
        }
        // phpspec gives examples the same collaborators as `let()`, which can be the only one to have type hints
        $parameters = [...$example->params, ...($specification->getMethod('let')?->params ?? [])];
        foreach ($parameters as $parameter) {
            if (null !== $parameter->type && $this->isVariable($parameter->var, $variable->name)) {
                return $this->guessFromTypeHint($parameter->type);
            }
        }

        return [];
    }

    private function isSetByLoop(string $name, Stmt\Foreach_ $loop): bool
    {
        $targets = null === $loop->keyVar ? [$loop->valueVar] : [$loop->keyVar, $loop->valueVar];

        return [] !== (new NodeFinder())->find($targets, fn (Node $node): bool => $this->isVariable($node, $name));
    }

    /**
     * @return string[] `mixed` if we can't tell, as ignoring some values would give a type that refuses them
     */
    private function guessFromLoop(string $name, Stmt\Foreach_ $loop, Stmt\ClassMethod $example, Stmt\Class_ $specification): array
    {
        $array = $this->findArray($loop->expr, $example, $specification);
        if (null === $array || !$this->isVariable($loop->valueVar, $name)) {
            return [self::UNKNOWN];
        }
        $types = [];
        foreach ($array->items as $item) {
            $itemTypes = null === $item || $item->unpack ? [] : $this->guess($item->value, $example, $specification);
            $types = [...$types, ...([] === $itemTypes ? [self::UNKNOWN] : $itemTypes)];
        }

        return $types;
    }

    private function findArray(Expr $value, Stmt\ClassMethod $example, Stmt\Class_ $specification): ?Expr\Array_
    {
        if ($value instanceof Expr\Variable) {
            $assignments = (new NodeFinder())->find($example, fn (Node $node): bool => $node instanceof Expr\Assign
                && is_string($value->name)
                && $this->isVariable($node->var, $value->name)
                && $node->getEndFilePos() < $value->getStartFilePos());
            $value = [] === $assignments ? $value : end($assignments)->expr;
        }
        $isOwnConstant = $value instanceof Expr\ClassConstFetch
            && $value->class instanceof Node\Name
            && in_array($value->class->toLowerString(), ['self', 'static'], true)
            && $value->name instanceof Node\Identifier;
        if ($isOwnConstant) {
            $value = $this->findConstantValue($value->name->toString(), $specification);
        }

        return $value instanceof Expr\Array_ ? $value : null;
    }

    /**
     * @return string[]
     */
    private function guessFromTypeHint(?Node $type): array
    {
        return match (true) {
            $type instanceof Node\Identifier => 'mixed' === $type->toLowerString() ? [] : [$type->toLowerString()],
            $type instanceof Node\Name => [$type->toString()],
            $type instanceof Node\NullableType => [...$this->guessFromTypeHint($type->type), 'null'],
            $type instanceof Node\UnionType => array_merge(...array_map($this->guessFromTypeHint(...), $type->types)),
            default => [],
        };
    }

    /**
     * @return string[]
     */
    private function guessFromClassConstant(Expr\ClassConstFetch $fetch, Stmt\ClassMethod $example, Stmt\Class_ $specification): array
    {
        if (!$fetch->class instanceof Node\Name || !$fetch->name instanceof Node\Identifier) {
            return [];
        }
        $name = $fetch->name->toString();
        if ('class' === strtolower($name)) {
            return ['string'];
        }
        if (!in_array($fetch->class->toLowerString(), ['self', 'static'], true)) {
            return $this->guessFromConstant($fetch->class->toString().'::'.$name);
        }
        $value = $this->findConstantValue($name, $specification);

        return null === $value ? [] : $this->guess($value, $example, $specification);
    }

    /**
     * @return string[]
     */
    private function guessFromConstant(string $name): array
    {
        try {
            return defined($name) ? [get_debug_type(constant($name))] : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function findConstantValue(string $name, Stmt\Class_ $specification): ?Expr
    {
        foreach ($specification->getConstants() as $constants) {
            foreach ($constants->consts as $constant) {
                if ($name === $constant->name->toString()) {
                    return $constant->value;
                }
            }
        }

        return null;
    }

    public function evaluateString(Expr $value, Stmt\Class_ $specification): ?string
    {
        if ($value instanceof Scalar\String_) {
            return $value->value;
        }
        if (!$value instanceof Expr\ClassConstFetch || !$value->class instanceof Node\Name || !$value->name instanceof Node\Identifier) {
            return null;
        }
        if ('class' === $value->name->toLowerString()) {
            return $value->class->toString();
        }
        $constant = $this->findConstantValue($value->name->toString(), $specification);

        return null === $constant ? null : $this->evaluateString($constant, $specification);
    }

    /**
     * @param string[] $types
     */
    public function combine(array $types): string
    {
        $types = array_values(array_unique($types));
        if (in_array(self::UNKNOWN, $types, true)) {
            return self::UNKNOWN;
        }
        // `object` means that a method or property of the value is used, so if we also know its class then it's that one
        if ([] !== array_filter($types, $this->isObject(...))) {
            $types = array_values(array_diff($types, ['object']));
        }
        // PHP refuses types which are already included in another one
        if (in_array('iterable', $types, true)) {
            $types = array_values(array_diff($types, ['array']));
        }
        $isNullable = in_array('null', $types, true);
        $types = array_values(array_diff($types, ['null']));
        if ([] === $types) {
            return self::UNKNOWN;
        }
        if (!$isNullable) {
            return implode('|', $types);
        }

        return 1 === count($types) ? '?'.$types[0] : implode('|', $types).'|null';
    }

    private function isObject(string $type): bool
    {
        return !in_array($type, ['array', 'bool', 'callable', 'float', 'int', 'iterable', 'null', 'object', 'string'], true);
    }

    private function isVariable(Node $node, string $name): bool
    {
        return $node instanceof Expr\Variable && $name === $node->name;
    }
}
