<?php

declare(strict_types=1);

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Visibility\Rector\ClassMethod\ExplicitPublicClassMethodRector;

return RectorConfig::configure()
    ->withCache(
        '/tmp/rector',
        FileCacheStorage::class,
    )
    ->withPaths([
        __DIR__,
    ])
    ->withSkip([
        // —— Excluded paths ———————————————————————————————————————————————————
        // Excluded folders
        __DIR__.'/vendor',

        // —— Excluded rules ———————————————————————————————————————————————————
        StringClassNameToClassConstantRector::class,
        // phpspec style: no visibility keyword on examples
        ExplicitPublicClassMethodRector::class => [
            __DIR__.'/spec',
        ],
    ])
    ->withPhpSets(php81: true)
    ->withRules([
    ]);
