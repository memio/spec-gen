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
 * With an empty value, phpspec tells what it expected instead.
 *
 * It's also the default value of the arguments that some examples leave out.
 */
class DefaultValueGuesser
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
     * @return string|null null if there's none (e.g. we don't know how to create an object)
     */
    public function guess(string $type): ?string
    {
        $types = explode('|', $type);
        if (str_starts_with($type, '?') || [] !== array_intersect(['mixed', 'null'], $types)) {
            return 'null';
        }
        foreach ($types as $name) {
            if (isset(self::VALUES[$name])) {
                return self::VALUES[$name];
            }
        }

        return null;
    }
}
