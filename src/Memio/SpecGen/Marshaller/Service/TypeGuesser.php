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

use Prophecy\Doubler\DoubleInterface;
use Prophecy\Doubler\Generator\ReflectionInterface;
use Prophecy\Prophecy\ProphecySubjectInterface;

class TypeGuesser
{
    public function guess($variable): string
    {
        if (!is_string($variable) && is_callable($variable)) {
            return 'callable';
        }
        if (!is_object($variable)) {
            return $this->getNonObjectType($variable);
        }
        $interfaces = class_implements($variable);
        unset($interfaces[DoubleInterface::class]);
        unset($interfaces[ProphecySubjectInterface::class]);
        unset($interfaces[ReflectionInterface::class]);
        $interface = current($interfaces);
        if (false !== $interface) {
            return $interface;
        }
        if ($variable instanceof ProphecySubjectInterface) {
            return get_parent_class($variable);
        }

        return $variable::class;
    }

    /**
     * Same as `guess()`, when we only have the name of the type and not the value.
     */
    public function normalize(string $type): string
    {
        if ('Closure' === $type) {
            return 'callable';
        }
        $interfaces = class_exists($type) ? class_implements($type) : [];

        return [] === $interfaces ? $type : (string) current($interfaces);
    }

    private function getNonObjectType($variable): string
    {
        $normalizations = [
            'boolean' => 'bool',
            'integer' => 'int',
            'double' => 'float',
            'NULL' => 'mixed',
            'resource' => 'mixed',
            'resource (closed)' => 'mixed',
        ];
        $type = gettype($variable);
        if (isset($normalizations[$type])) {
            $type = $normalizations[$type];
        }

        return $type;
    }
}
