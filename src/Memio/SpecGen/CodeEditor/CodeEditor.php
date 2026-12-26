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

namespace Memio\SpecGen\CodeEditor;

use Gnugat\Redaktilo\Editor;
use Gnugat\Redaktilo\File;
use Memio\SpecGen\CommandBus\Command;
use Memio\SpecGen\CommandBus\CommandBus;

/**
 * Facade to enable the "Code Editor" metaphor.
 */
class CodeEditor
{
    public function __construct(
        private readonly CommandBus $commandBus,
        private readonly Editor $editor,
    ) {
    }

    public function open(string $filename): File
    {
        return $this->editor->open($filename);
    }

    public function save(File $file): void
    {
        $this->editor->save($file);
    }

    public function handle(Command $command): void
    {
        $this->commandBus->handle($command);
    }
}
