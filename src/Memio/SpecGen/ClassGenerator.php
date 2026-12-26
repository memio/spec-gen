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

use Memio\Model\File;
use Memio\Model\Objekt;
use Memio\PrettyPrinter\PrettyPrinter;
use PhpSpec\CodeGenerator\Generator\PromptingGenerator;
use PhpSpec\CodeGenerator\TemplateRenderer;
use PhpSpec\Console\ConsoleIO;
use PhpSpec\Locator\Resource;
use PhpSpec\Process\Context\ExecutionContext;
use PhpSpec\Util\Filesystem;

/**
 * When phpspec finds a specification of a class that doesn't exist, it calls this generator.
 */
class ClassGenerator extends PromptingGenerator
{
    public function __construct(
        ConsoleIO $io,
        TemplateRenderer $templates,
        Filesystem $filesystem,
        ExecutionContext $executionContext,
        private readonly PrettyPrinter $prettyPrinter,
    ) {
        parent::__construct($io, $templates, $filesystem, $executionContext);
    }

    public function supports(Resource $resource, string $generation, array $data): bool
    {
        return 'class' === $generation;
    }

    public function getPriority(): int
    {
        return 0;
    }

    protected function renderTemplate(Resource $resource, string $filepath): string
    {
        $namespace = $resource->getSrcNamespace();
        // Projects can have their own phpspec template for classes, in which case it is used
        $content = $this->getTemplateRenderer()->render('class', [
            '%filepath%' => $filepath,
            '%name%' => $resource->getName(),
            '%namespace%' => $namespace,
            '%namespace_block%' => '' !== $namespace ? "\n\nnamespace $namespace;" : '',
        ]);
        if ('' !== $content) {
            return $content;
        }
        $file = (new File($filepath))->setStructure(new Objekt($resource->getSrcClassname()));

        return $this->prettyPrinter->generateCode($file);
    }

    protected function getFilePath(Resource $resource): string
    {
        return $resource->getSrcFilename();
    }

    protected function getGeneratedMessage(Resource $resource, string $filepath): string
    {
        return sprintf(
            "<info>Class <value>%s</value> created in <value>%s</value>.</info>\n",
            $resource->getSrcClassname(),
            $filepath,
        );
    }
}
