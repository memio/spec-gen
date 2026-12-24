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

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use PhpParser\ParserFactory;

/**
 * phpspec doesn't tell what a missing method should return,
 * so we read it from the specification: what do its examples expect of the method?
 *
 * + `$this->getName()->shouldReturn('Arthur')`: a string
 * + `$this->getUser()->shouldReturn($user)`: the type hint of `$user`
 * + `$this->getUser()->shouldHaveType(User::class)`: a `User`
 * + `$this->save($user);`: nothing, so void
 *
 * When examples disagree we get a union, and when we can't tell we get `mixed`.
 */
class ReturnTypeGuesser
{
    private const UNKNOWN = 'mixed';

    /** Matchers which compare the returned value with their first argument */
    private const VALUE_MATCHERS = [
        'shouldbe',
        'shouldbeequalto',
        'shouldbelike',
        'shouldequal',
        'shouldreturn',
    ];

    /** Matchers which expect their first argument to be a class name */
    private const CLASS_MATCHERS = [
        'shouldbeaninstanceof',
        'shouldhavetype',
        'shouldimplement',
        'shouldreturnaninstanceof',
    ];

    /** Matchers which only support one type */
    private const TYPE_MATCHERS = [
        'shouldbeapproximately' => 'float',
        'shouldbearray' => 'array',
        'shouldbebool' => 'bool',
        'shouldbeboolean' => 'bool',
        'shouldbecallable' => 'callable',
        'shouldbedouble' => 'float',
        'shouldbefloat' => 'float',
        'shouldbeint' => 'int',
        'shouldbeinteger' => 'int',
        'shouldbeiterable' => 'iterable',
        'shouldbenull' => 'null',
        'shouldbeobject' => 'object',
        'shouldbestring' => 'string',
        'shouldendwith' => 'string',
        'shouldhavecount' => 'array',
        'shouldhavekey' => 'array',
        'shouldhavekeywithvalue' => 'array',
        'shoulditerateas' => 'iterable',
        'shoulditeratelike' => 'iterable',
        'shouldmatch' => 'string',
        'shouldstartwith' => 'string',
        'shouldstartiteratingas' => 'iterable',
        'shouldyield' => 'iterable',
        'shouldyieldlike' => 'iterable',
    ];

    /** PHP only accepts those return types */
    private const MAGIC_METHODS = [
        '__clone' => 'void',
        '__isset' => 'bool',
        '__serialize' => 'array',
        '__set' => 'void',
        '__tostring' => 'string',
        '__unserialize' => 'void',
        '__unset' => 'void',
    ];

    public function guess(string $specFilename, string $methodName): string
    {
        $methodName = strtolower($methodName);
        if (isset(self::MAGIC_METHODS[$methodName])) {
            return self::MAGIC_METHODS[$methodName];
        }
        $specification = $this->parse($specFilename);
        if (null === $specification) {
            return self::UNKNOWN;
        }

        $types = [];
        $isValueUsed = false;
        foreach ($specification->getMethods() as $example) {
            foreach ($this->findCalls($example, $methodName) as $call) {
                foreach ($this->findUsages($call, $example) as $usage) {
                    if ($usage instanceof Stmt\Expression) {
                        continue;
                    }
                    $isValueUsed = true;
                    $types = [...$types, ...$this->guessFromUsage($usage, $example, $specification)];
                }
            }
        }
        if (!$isValueUsed) {
            return 'void';
        }

        return $this->combine($types);
    }

    private function parse(string $specFilename): ?Stmt\Class_
    {
        if (!is_file($specFilename)) {
            return null;
        }
        try {
            $statements = (new ParserFactory())->createForHostVersion()->parse(file_get_contents($specFilename));
        } catch (Error) {
            return null;
        }
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());
        $traverser->addVisitor(new ParentConnectingVisitor());

        return (new NodeFinder())->findFirstInstanceOf($traverser->traverse($statements), Stmt\Class_::class);
    }

    /**
     * @return Expr[] every `$this->methodName()` in the example
     */
    private function findCalls(Stmt\ClassMethod $example, string $methodName): array
    {
        return (new NodeFinder())->find($example, fn (Node $node): bool => $node instanceof Expr\MethodCall
            && $this->isVariable($node->var, 'this')
            && $node->name instanceof Node\Identifier
            && $methodName === $node->name->toLowerString());
    }

    /**
     * What's done with the returned value: follows it if it's put in a variable.
     *
     * @return Node[]
     */
    private function findUsages(Expr $call, Stmt\ClassMethod $example): array
    {
        $parent = $call->getAttribute('parent');
        $isAssigned = $parent instanceof Expr\Assign
            && $parent->expr === $call
            && $parent->var instanceof Expr\Variable
            && is_string($parent->var->name);
        if (!$isAssigned) {
            return [$parent];
        }
        $variables = (new NodeFinder())->find($example, fn (Node $node): bool => $this->isVariable($node, $parent->var->name)
            && $node->getStartFilePos() > $call->getEndFilePos());

        // The value is put in a variable, so there is one even if it isn't used
        return [$parent, ...array_map(static fn (Node $variable): Node => $variable->getAttribute('parent'), $variables)];
    }

    /**
     * @return string[]
     */
    private function guessFromUsage(Node $usage, Stmt\ClassMethod $example, Stmt\Class_ $specification): array
    {
        if ($usage instanceof Expr\ArrayDimFetch) {
            return ['array'];
        }
        if ($usage instanceof Expr\PropertyFetch) {
            return ['object'];
        }
        if (!$usage instanceof Expr\MethodCall || !$usage->name instanceof Node\Identifier) {
            return [];
        }
        $matcher = $usage->name->toLowerString();
        if (!str_starts_with($matcher, 'should')) {
            return 'getwrappedobject' === $matcher ? [] : ['object'];
        }
        if (isset(self::TYPE_MATCHERS[$matcher])) {
            return [self::TYPE_MATCHERS[$matcher]];
        }
        $argument = $usage->isFirstClassCallable() ? null : ($usage->getArgs()[0]->value ?? null);
        if (null === $argument) {
            return [];
        }
        if (in_array($matcher, self::CLASS_MATCHERS, true)) {
            $class = $this->evaluateString($argument, $specification);

            return null === $class ? ['object'] : [ltrim($class, '\\')];
        }

        return in_array($matcher, self::VALUE_MATCHERS, true)
            ? $this->guessFromValue($argument, $example, $specification)
            : [];
    }

    /**
     * @return string[]
     */
    private function guessFromValue(Expr $value, Stmt\ClassMethod $example, Stmt\Class_ $specification): array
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
            $value instanceof Expr\UnaryMinus => $this->guessFromValue($value->expr, $example, $specification),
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
                && 'getwrappedobject' === $value->name->toLowerString() => $this->guessFromValue($value->var, $example, $specification),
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
        if ([] !== $assignments) {
            return $this->guessFromValue(end($assignments)->expr, $example, $specification);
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

        return null === $value ? [] : $this->guessFromValue($value, $example, $specification);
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

    private function evaluateString(Expr $value, Stmt\Class_ $specification): ?string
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
    private function combine(array $types): string
    {
        $types = array_values(array_unique($types));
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
