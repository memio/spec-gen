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
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * phpspec doesn't tell what a missing method should return,
 * so we read it from the specification: what do its examples expect of the method?
 *
 * + `$this->getName()->shouldReturn('Arthur')`: a string
 * + `$this->getUser()->shouldReturn($user)`: the type hint of `$user`
 * + `$this->getUser()->shouldHaveType(User::class)`: a `User`
 * + `$this->save($user);`: nothing, so void
 * + `$this->save($user)->shouldReturn(null);`: void too, if it's the same in all examples
 *
 * When examples disagree we get a union, and when we can't tell we get `mixed`.
 */
class ReturnTypeGuesser
{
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

    public function __construct(
        private readonly ClassParser $classParser = new ClassParser(),
        private readonly ValueTypeGuesser $valueTypeGuesser = new ValueTypeGuesser(),
    ) {
    }

    public function guess(string $specFilename, string $methodName): string
    {
        $methodName = strtolower($methodName);
        if (isset(self::MAGIC_METHODS[$methodName])) {
            return self::MAGIC_METHODS[$methodName];
        }
        $specification = $this->classParser->parse($specFilename);
        if (null === $specification) {
            return ValueTypeGuesser::UNKNOWN;
        }

        $types = [];
        $isValueUsed = false;
        $isAlwaysNull = true;
        foreach ($specification->getMethods() as $example) {
            foreach ($this->findCalls($example, $methodName) as $call) {
                foreach ($this->findUsages($call, $example) as $usage) {
                    if ($usage instanceof Stmt\Expression) {
                        continue;
                    }
                    $isValueUsed = true;
                    if ($usage instanceof Expr\Assign && $usage->expr === $call) {
                        continue;
                    }
                    // Values we can't read are ignored, the other examples tell the type
                    $usageTypes = array_values(array_diff(
                        $this->guessFromUsage($usage, $example, $specification),
                        [ValueTypeGuesser::UNKNOWN],
                    ));
                    $isAlwaysNull = $isAlwaysNull && ['null'] === $usageTypes;
                    $types = [...$types, ...$usageTypes];
                }
            }
        }
        // A method without return type hint nor `return` gives `null`
        if (!$isValueUsed || ([] !== $types && $isAlwaysNull)) {
            return 'void';
        }

        return $this->valueTypeGuesser->combine($types);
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
            $class = $this->valueTypeGuesser->evaluateString($argument, $specification);

            return null === $class ? ['object'] : [ltrim($class, '\\')];
        }

        return in_array($matcher, self::VALUE_MATCHERS, true)
            ? $this->valueTypeGuesser->guess($argument, $example, $specification)
            : [];
    }

    private function isVariable(Node $node, string $name): bool
    {
        return $node instanceof Expr\Variable && $name === $node->name;
    }
}
