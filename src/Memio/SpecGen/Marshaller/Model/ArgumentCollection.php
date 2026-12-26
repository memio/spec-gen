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

namespace Memio\SpecGen\Marshaller\Model;

use Memio\Model\Argument;

class ArgumentCollection
{
    /** @var Argument[] */
    private array $arguments = [];

    public function add(string $type, string $name, ?string $defaultValue = null): void
    {
        $argument = new Argument($type, $name);
        if (null !== $defaultValue) {
            $argument->setDefaultValue($defaultValue);
        }
        $this->arguments[] = $argument;
    }

    /**
     * @return Argument[] with a number at the end of the names that are used many times
     */
    public function all(): array
    {
        $names = array_map(static fn (Argument $argument): string => $argument->name, $this->arguments);
        $counts = array_count_values($names);
        $numbers = [];
        $arguments = [];
        foreach ($this->arguments as $argument) {
            $name = $argument->name;
            if ($counts[$name] > 1) {
                do {
                    $numbers[$name] = ($numbers[$name] ?? 0) + 1;
                } while (in_array($name.$numbers[$name], $names, true));
                $name .= $numbers[$name];
            }
            $argument->name = $name;
            $arguments[] = $argument;
        }

        return $arguments;
    }
}
