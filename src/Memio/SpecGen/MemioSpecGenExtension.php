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

namespace Memio\SpecGen;

use Memio\SpecGen\GenerateConstructor\GeneratedConstructor;
use Memio\SpecGen\GenerateMethod\GeneratedMethod;
use PhpSpec\Extension;
use PhpSpec\ServiceContainer;

/**
 * Adding to phpspec's Dependency Injection Container Memio SpecGen's services.
 *
 * Here we over write phpspec's generators by ours.
 */
class MemioSpecGenExtension implements Extension
{
    private const CODE_GENERATOR_TAG = ['code_generator.generators'];

    public function load(ServiceContainer $container, array $params): void
    {
        $this->defineSharedServices($container);
        $this->defineCodeEditor($container);
        $this->defineGenerateConstructorHandler($container);
        $this->defineGenerateMethodHandler($container);
        $this->defineGenerators($container);
    }

    private function defineSharedServices(ServiceContainer $container): void
    {
        $container->define('redaktilo.editor', fn () => \Gnugat\Redaktilo\EditorFactory::createEditor());
        $container->define('memio.pretty_printer', fn () => \Memio\Memio\Config\Build::prettyPrinter());
        $container->define('memio_spec_gen.event_dispatcher', fn (ServiceContainer $container) => new \Symfony\Component\EventDispatcher\EventDispatcher());
        $container->define('memio_spec_gen.command_bus', fn (ServiceContainer $container) => new CommandBus\CommandBus());
        $container->define('memio_spec_gen.class_importer', fn () => new Marshaller\Service\ClassImporter());
        $container->define('memio_spec_gen.variable_argument_marshaller', fn (ServiceContainer $container) => new Marshaller\VariableArgumentMarshaller(
            new Marshaller\Service\NameGuesser(),
            new Marshaller\Service\ArgumentTypeGuesser(),
            new Marshaller\Service\ArgumentNameGuesser(),
        ));
    }

    private function defineCodeEditor(ServiceContainer $container): void
    {
        $container->define('memio_spec_gen.code_editor', function (ServiceContainer $container) {
            $editor = $container->get('redaktilo.editor');
            $prettyPrinter = $container->get('memio.pretty_printer');

            $insertConstructorHandler = new CodeEditor\InsertConstructorHandler($editor, $prettyPrinter);
            $insertMethodHandler = new CodeEditor\InsertMethodHandler($editor, $prettyPrinter);
            $insertUseStatementHandler = new CodeEditor\InsertUseStatementHandler(
                $editor,
                $prettyPrinter,
            );
            $insertUseStatementsHandler = new CodeEditor\InsertUseStatementsHandler(
                $editor,
                $insertUseStatementHandler,
            );
            $insertPropertyHandler = new CodeEditor\InsertPropertyHandler(
                $editor,
                $prettyPrinter,
            );
            $insertPropertiesHandler = new CodeEditor\InsertPropertiesHandler(
                $insertPropertyHandler,
            );

            $commandBus = new CommandBus\CommandBus();
            $commandBus->addCommandHandler($insertConstructorHandler);
            $commandBus->addCommandHandler($insertMethodHandler);
            $commandBus->addCommandHandler($insertUseStatementHandler);
            $commandBus->addCommandHandler($insertUseStatementsHandler);
            $commandBus->addCommandHandler($insertPropertyHandler);
            $commandBus->addCommandHandler($insertPropertiesHandler);

            return new CodeEditor\CodeEditor($commandBus, $editor);
        });
    }

    private function defineGenerateConstructorHandler(ServiceContainer $container): void
    {
        $eventDispatcher = $container->get('memio_spec_gen.event_dispatcher');
        $commandBus = $container->get('memio_spec_gen.command_bus');

        $insertGeneratedConstructorListener = new GenerateConstructor\InsertGeneratedConstructorListener(
            $container->get('memio_spec_gen.code_editor'),
            $container->get('memio.pretty_printer'),
        );
        $logGeneratedConstructorListener = new GenerateConstructor\LogGeneratedConstructorListener(
            $container->get('console.io'),
        );
        $eventDispatcher->addListener(GeneratedConstructor::EVENT_NAME, [$insertGeneratedConstructorListener, 'onGeneratedConstructor']);
        $eventDispatcher->addListener(GeneratedConstructor::EVENT_NAME, [$logGeneratedConstructorListener, 'onGeneratedConstructor']);

        $generateConstructorHandler = new GenerateConstructor\GenerateConstructorHandler(
            $container->get('memio_spec_gen.event_dispatcher'),
            $container->get('memio_spec_gen.variable_argument_marshaller'),
            $container->get('memio_spec_gen.class_importer'),
            new Marshaller\Service\ClassParser(),
        );
        $commandBus->addCommandHandler($generateConstructorHandler);
    }

    private function defineGenerateMethodHandler(ServiceContainer $container): void
    {
        $eventDispatcher = $container->get('memio_spec_gen.event_dispatcher');
        $commandBus = $container->get('memio_spec_gen.command_bus');

        $insertGeneratedMethodListener = new GenerateMethod\InsertGeneratedMethodListener(
            $container->get('memio_spec_gen.code_editor'),
            $container->get('memio.pretty_printer'),
        );
        $logGeneratedMethodListener = new GenerateMethod\LogGeneratedMethodListener(
            $container->get('console.io'),
        );
        $eventDispatcher->addListener(GeneratedMethod::EVENT_NAME, [$insertGeneratedMethodListener, 'onGeneratedMethod']);
        $eventDispatcher->addListener(GeneratedMethod::EVENT_NAME, [$logGeneratedMethodListener, 'onGeneratedMethod']);

        $generateMethodHandler = new GenerateMethod\GenerateMethodHandler(
            $container->get('memio_spec_gen.event_dispatcher'),
            $container->get('memio_spec_gen.variable_argument_marshaller'),
            new Marshaller\Service\ReturnTypeGuesser(),
            $container->get('memio_spec_gen.class_importer'),
            new Marshaller\Service\ClassParser(),
            new Marshaller\Service\DefaultValueGuesser(),
        );
        $commandBus->addCommandHandler($generateMethodHandler);

        $generateNamedConstructorHandler = new GenerateNamedConstructor\GenerateNamedConstructorHandler(
            $container->get('memio_spec_gen.event_dispatcher'),
            $container->get('memio_spec_gen.variable_argument_marshaller'),
            $container->get('memio_spec_gen.class_importer'),
            new Marshaller\Service\ClassParser(),
        );
        $commandBus->addCommandHandler($generateNamedConstructorHandler);
    }

    private function defineGenerators(ServiceContainer $container): void
    {
        $container->define('code_generator.generators.class', fn (ServiceContainer $container) => new \PhpSpec\CodeGenerator\Generator\NewFileNotifyingGenerator(
            new ClassGenerator(
                $container->get('console.io'),
                $container->get('code_generator.templates'),
                $container->get('util.filesystem'),
                $container->get('process.executioncontext'),
                $container->get('memio.pretty_printer'),
            ),
            $container->get('event_dispatcher'),
            $container->get('util.filesystem'),
        ), self::CODE_GENERATOR_TAG);
        $container->define('code_generator.generators.method', fn (ServiceContainer $container) => new MethodGenerator($container->get('memio_spec_gen.command_bus')), self::CODE_GENERATOR_TAG);
        $container->define('code_generator.generators.named_constructor', fn (ServiceContainer $container) => new NamedConstructorGenerator($container->get('memio_spec_gen.command_bus')), self::CODE_GENERATOR_TAG);
        $container->define('code_generator.generators.constructor', fn (ServiceContainer $container) => new ConstructorGenerator($container->get('memio_spec_gen.command_bus')), self::CODE_GENERATOR_TAG);
    }
}
