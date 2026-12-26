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

namespace spec\Memio\SpecGen\GenerateConstructor;

use Memio\Model\Argument;
use Memio\Model\File;
use Memio\Model\Method;
use Memio\Model\Objekt;
use Memio\Model\Property;
use Memio\SpecGen\GenerateConstructor\GeneratedConstructor;
use PhpSpec\Console\ConsoleIO;
use PhpSpec\ObjectBehavior;

class LogGeneratedConstructorListenerSpec extends ObjectBehavior
{
    const CLASS_NAME = 'MyClass';
    const METHOD_NAME = '__construct';
    const PROPERTIES_COUNT = 2;

    function let(ConsoleIO $io): void
    {
        $this->beConstructedWith($io);
    }

    function it_logs_the_generated_constructor(ConsoleIO $io): void
    {
        $method = (new Method(self::METHOD_NAME))
            ->addArgument((new Argument('int', 'promoted'))->makePrivate()->makeReadonly())
            ->addArgument(new Argument('callable', 'notPromoted'));
        $property = new Property('notPromoted');
        $object = (new Objekt('Vendor\Project\\'.self::CLASS_NAME))
            ->addMethod($method)
            ->addProperty($property);
        $file = (new File('/tmp/test.php'))->setStructure($object);

        $generatedConstructor = new GeneratedConstructor($file);

        $className = self::CLASS_NAME;
        $propertiesCount = self::PROPERTIES_COUNT;
        $io->write(
            <<<OUTPUT

                  <info>Generated <value>$propertiesCount</value> properties for <value>$className</value>, with its constructor</info>

                OUTPUT
        )->shouldBeCalled();

        $this->onGeneratedConstructor($generatedConstructor);
    }
}
