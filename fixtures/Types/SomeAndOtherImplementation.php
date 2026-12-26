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

namespace Memio\SpecGen\Fixtures\Types;

class SomeAndOtherImplementation implements SomeInterface, OtherInterface
{
    public function doSomething(): void
    {
    }

    public function doSomethingElse(): void
    {
    }
}
