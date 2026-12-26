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

use Memio\SpecGen\MemioSpecGenExtension;
use PhpSpec\CodeGenerator\TemplateRenderer;
use PhpSpec\Process\Context\JsonExecutionContext;
use PhpSpec\ServiceContainer;
use PhpSpec\ServiceContainer\IndexedServiceContainer;
use PhpSpec\Util\Filesystem;
use Symfony\Component\EventDispatcher\EventDispatcher;

class Build
{
    private static $serviceContainer;

    public static function serviceContainer(): ServiceContainer
    {
        if (null === self::$serviceContainer) {
            self::$serviceContainer = new IndexedServiceContainer();

            self::$serviceContainer->define('console.io', fn (ServiceContainer $container) => new NullIO());

            self::$serviceContainer->define('util.filesystem', fn (ServiceContainer $container) => new Filesystem());
            self::$serviceContainer->define('code_generator.templates', fn (ServiceContainer $container) => new TemplateRenderer($container->get('util.filesystem')));
            self::$serviceContainer->define('process.executioncontext', fn (ServiceContainer $container) => new JsonExecutionContext());
            self::$serviceContainer->define('event_dispatcher', fn (ServiceContainer $container) => new EventDispatcher());

            $memioSpecGenExtension = new MemioSpecGenExtension();
            $memioSpecGenExtension->load(self::$serviceContainer, []);
        }

        return self::$serviceContainer;
    }

    public static function fixtures(): void
    {
    }
}
