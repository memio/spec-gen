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

namespace Memio\SpecGen\GenerateNamedConstructor;

class NamedConstructorBody
{
    public const WITHOUT_ARGUMENTS = '        return new self();';

    /**
     * @param string[] $names    of the named constructor's arguments
     * @param int      $required how many arguments the constructor needs
     * @param int      $total    how many arguments the constructor accepts
     */
    public static function generate(array $names, int $required, int $total): string
    {
        if (count($names) < $required || count($names) > $total) {
            return "        throw new \\BadMethodCallException('Mismatch between the number of arguments of the factory method and constructor');";
        }

        return '        return new self('.implode(', ', array_map(static fn (string $name): string => '$'.$name, $names)).');';
    }
}
