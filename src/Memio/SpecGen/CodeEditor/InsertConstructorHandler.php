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
use Memio\Model\Argument;
use Memio\Model\Method;
use Memio\PrettyPrinter\PrettyPrinter;
use Memio\SpecGen\CommandBus\Command;
use Memio\SpecGen\CommandBus\CommandHandler;
use Memio\SpecGen\GenerateNamedConstructor\NamedConstructorBody;

class InsertConstructorHandler implements CommandHandler
{
    public const CONSTRUCTOR = '/function __construct\(/';
    public const PLACEHOLDER = '/^    private function __construct\(\)\R    \{\R    \}$/m';
    /** Named constructors generated when there was no constructor yet */
    public const NAMED_CONSTRUCTOR = '/^(    public static function \w+\(([^{]*)\): self(?:\n    \{| \{)\n)        return new self\(\);$/m';
    public const METHOD = '/^    public function /';
    public const CLASS_ENDING = '/^}$/';

    public function __construct(
        private readonly Editor $editor,
        private readonly PrettyPrinter $prettyPrinter,
    ) {
    }

    public function supports(Command $command): bool
    {
        return $command instanceof InsertConstructor;
    }

    public function handle(Command $command): void
    {
        if ($this->editor->hasBelow($command->file, self::CONSTRUCTOR, 0)) {
            $this->replacePlaceholder($command);

            return;
        }
        if ($this->editor->hasBelow($command->file, self::METHOD, 0)) {
            $this->editor->jumpBelow($command->file, self::METHOD, 0);
            $this->editor->insertAbove($command->file, '');
        } else {
            $this->editor->jumpBelow($command->file, self::CLASS_ENDING, 0);
        }
        $generatedCode = $this->prettyPrinter->generateCode($command->method);
        $this->editor->insertAbove($command->file, $generatedCode);
        $command->file->decrementCurrentLineNumber(1);
        $line = $command->file->getLine();
        if ('{' !== $line && '' !== $line) {
            $this->editor->insertBelow($command->file, '');
        }
    }

    private function replacePlaceholder(InsertConstructor $command): void
    {
        $code = implode("\n", $command->file->getLines());
        if (1 !== preg_match(self::PLACEHOLDER, $code)) {
            return;
        }
        $generatedCode = $this->prettyPrinter->generateCode($command->method);
        $code = (string) preg_replace_callback(self::PLACEHOLDER, static fn (): string => $generatedCode, $code, 1);
        $code = (string) preg_replace_callback(
            self::NAMED_CONSTRUCTOR,
            fn (array $matches): string => $matches[1].$this->generateNamedConstructorBody($matches[2], $command->method),
            $code,
        );
        $command->file->setLines(explode("\n", $code));
    }

    private function generateNamedConstructorBody(string $parameters, Method $constructor): string
    {
        preg_match_all('/\$(\w+)/', $parameters, $matches);
        $required = array_filter($constructor->arguments, static fn (Argument $argument): bool => null === $argument->defaultValue);

        return NamedConstructorBody::generate($matches[1], count($required), count($constructor->arguments));
    }
}
