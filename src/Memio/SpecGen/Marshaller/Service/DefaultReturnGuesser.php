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
 * PHP throws a `TypeError` when a method with a return type returns nothing.
 * With a default value, phpspec tells what it expected instead.
 */
class DefaultReturnGuesser
{
    private const VALUES = [
        'static' => '$this',
        'string' => "''",
        'int' => '0',
        'float' => '0.0',
        'bool' => 'false',
        'array' => '[]',
        'iterable' => '[]',
    ];

    /**
     * @return string|null null if nothing should or can be returned (e.g. we don't know how to create an object)
     */
    public function guess(string $returnType): ?string
    {
        $types = explode('|', $returnType);
        if (str_starts_with($returnType, '?') || [] !== array_intersect(['mixed', 'null'], $types)) {
            return 'null';
        }
        foreach ($types as $type) {
            if (isset(self::VALUES[$type])) {
                return self::VALUES[$type];
            }
        }

        return null;
    }
}
