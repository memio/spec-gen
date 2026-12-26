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

class NameGuesser
{
    /** For the types that don't tell what the argument is */
    public const GENERIC_NAME = 'argument';

    private const NON_OBJECT_TYPES = [
        'string',
        'bool',
        'int',
        'float',
        'callable',
        'array',
        'mixed',
        'iterable',
        'object',
    ];

    public function guess(string $type): string
    {
        $type = ltrim($type, '?');
        if (str_contains($type, '|') || in_array($type, self::NON_OBJECT_TYPES, true)) {
            return self::GENERIC_NAME;
        }
        $nameSpaceBits = explode('\\', $type);
        $name = lcfirst(end($nameSpaceBits));
        $interfaceSuffixPosition = strpos($name, 'Interface');
        $hasInterfaceSuffix = (false !== $interfaceSuffixPosition && 0 < $interfaceSuffixPosition);
        if (!$hasInterfaceSuffix) {
            return $name;
        }

        return substr($name, 0, $interfaceSuffixPosition);
    }
}
