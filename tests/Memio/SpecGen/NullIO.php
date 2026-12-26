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

namespace tests\Memio\SpecGen;

use PhpSpec\Console\ConsoleIO;

class NullIO extends ConsoleIO
{
    public function __construct()
    {
    }

    public function write(string $message, ?int $indent = null, bool $newline = false): void
    {
    }

    public function writeln(string $message = '', ?int $indent = null): void
    {
    }

    public function isVerbose(): bool
    {
        return false;
    }
}
