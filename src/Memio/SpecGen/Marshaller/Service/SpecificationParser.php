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
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use PhpParser\ParserFactory;

class SpecificationParser
{
    /**
     * @return Stmt\Class_|null null if the file doesn't exist, or has a syntax error
     */
    public function parse(string $specFilename): ?Stmt\Class_
    {
        if (!is_file($specFilename)) {
            return null;
        }
        try {
            $statements = (new ParserFactory())->createForHostVersion()->parse((string) file_get_contents($specFilename));
        } catch (Error) {
            return null;
        }
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());
        $traverser->addVisitor(new ParentConnectingVisitor());

        return (new NodeFinder())->findFirstInstanceOf($traverser->traverse($statements ?? []), Stmt\Class_::class);
    }
}
