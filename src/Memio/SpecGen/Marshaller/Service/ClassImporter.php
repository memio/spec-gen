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

use Memio\Model\File;
use Memio\Model\FullyQualifiedName;
use Memio\Model\Type;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * Adds the use statements a type needs, with an alias when its short name already means another class.
 */
class ClassImporter
{
    /**
     * @return string the type as it should be written in the file
     */
    public function import(File $file, string $type): string
    {
        $names = [];
        $model = new Type($type);
        foreach ([] === $model->types ? [$model] : $model->types as $part) {
            $names[] = $part->isObject() ? $this->importClass($file, ltrim($part->getName(), '\\')) : $part->getName();
        }
        $isMarkedAsNullable = str_starts_with($type, '?');

        return ($isMarkedAsNullable ? '?' : '').implode('|', $names);
    }

    public function importType(File $file, Type $type): Type
    {
        $isMarkedAsNullable = $type->isNullable && !$type->isUnionType;

        return new Type($this->import($file, ($isMarkedAsNullable ? '?' : '').$type->getName()));
    }

    private function importClass(File $file, string $class): string
    {
        $names = $this->findNames($file);
        foreach ($names as $name => $knownClass) {
            if (0 === strcasecmp($class, $knownClass)) {
                return (string) $name;
            }
        }
        $fullyQualifiedName = new FullyQualifiedName($class);
        $takenNames = array_map(strtolower(...), array_map(strval(...), array_keys($names)));
        if (in_array(strtolower($fullyQualifiedName->name), $takenNames, true)) {
            $fullyQualifiedName->setAlias($this->findAlias($fullyQualifiedName, $takenNames));
        }
        $file->addFullyQualifiedName($fullyQualifiedName);

        // Without alias, it's up to Memio to only keep the short name
        return $fullyQualifiedName->alias ?? $class;
    }

    /**
     * Prefixes the name with its namespaces, from the closest one, until it's available.
     *
     * @param string[] $takenNames
     */
    private function findAlias(FullyQualifiedName $fullyQualifiedName, array $takenNames): string
    {
        $alias = $fullyQualifiedName->name;
        $prefixes = '' === $fullyQualifiedName->namespace ? ['Base'] : explode('\\', $fullyQualifiedName->namespace);
        foreach (array_reverse($prefixes) as $prefix) {
            $alias = ucfirst($prefix).$alias;
            if (!in_array(strtolower($alias), $takenNames, true)) {
                return $alias;
            }
        }
        $number = 2;
        while (in_array(strtolower($alias.$number), $takenNames, true)) {
            ++$number;
        }

        return $alias.$number;
    }

    /**
     * @return array<string, string> classes, indexed by the name they have in the file
     */
    private function findNames(File $file): array
    {
        $names = [$file->structure->getName() => $file->structure->fullyQualifiedName->fullyQualifiedName];
        foreach ($file->fullyQualifiedNames as $fullyQualifiedName) {
            $names[$fullyQualifiedName->getName()] = $fullyQualifiedName->fullyQualifiedName;
        }
        $statements = $this->parse($file->filename);
        $nodeFinder = new NodeFinder();
        foreach ($nodeFinder->findInstanceOf($statements, Stmt\Use_::class) as $use) {
            foreach (Stmt\Use_::TYPE_NORMAL === $use->type ? $use->uses : [] as $item) {
                $names[$item->getAlias()->toString()] = $item->name->toString();
            }
        }
        foreach ($nodeFinder->findInstanceOf($statements, Stmt\GroupUse::class) as $use) {
            foreach ($use->uses as $item) {
                if (Stmt\Use_::TYPE_NORMAL === ($use->type | $item->type)) {
                    $names[$item->getAlias()->toString()] = $use->prefix->toString().'\\'.$item->name->toString();
                }
            }
        }
        // Classes from the same namespace are used without being imported
        foreach ($nodeFinder->findInstanceOf($statements, Name::class) as $name) {
            $class = $name->getAttribute('resolvedName');
            if ($class instanceof Name && $name->isUnqualified() && !$name->isSpecialClassName()) {
                $names[$name->toString()] ??= $class->toString();
            }
        }

        return $names;
    }

    /**
     * @return \PhpParser\Node[]
     */
    private function parse(string $filename): array
    {
        if (!is_file($filename)) {
            return [];
        }
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver(null, ['replaceNodes' => false]));
        try {
            $statements = (new ParserFactory())->createForHostVersion()->parse((string) file_get_contents($filename));

            return $traverser->traverse($statements ?? []);
        } catch (\PhpParser\Error) {
            return [];
        }
    }
}
