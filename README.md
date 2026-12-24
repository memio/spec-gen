# Memio's SpecGen

This extension for [phpspec](http://phpspec.net/) provides a powerful code generator:

* method generation:
    * it inserts method at the end of the class
    * it typehints arguments (uses interface when possible)
    * it adds a return type, guessed from what the examples expect
    * it names object arguments after their type (strips `Interface` suffix from names)
    * it names scalar arguments after a generic name (`argument`)
    * it adds number on names that could collide (e.g. `$argument1, $argument2`)
* constructor generation, same as method except:
    * it inserts constructor at the begining of the class
    * it promotes arguments to `private readonly` properties
* named constructor generation (`beConstructedThrough()`), same as method except:
    * its return type is `self`
    * it creates the object with its arguments, if the constructor requires as many
* it imports classes with an alias, when their short name is already used in the file
* class generation, with `declare(strict_types=1)`

> **Note**: SpecGen uses your phpspec template for classes if you have one,
> but it isn't compatible with the other phpspec templates.

> **Note**: phpspec's `--fake` option isn't supported.

## Installation

First install it using [Composer](https://getcomposer.org/download):

```console
composer require --dev "memio/spec-gen:^0.12.0@alpha" "memio/memio:^4.0@alpha" "memio/linter:^4.0@alpha" "memio/model:^4.0@alpha" "memio/pretty-printer:^4.0@alpha" "memio/twig-template-engine:^4.0@alpha" "memio/validator:^4.0@alpha"
```

> **Note**: v0.12 is an alpha because it needs Memio 4, which is one too.
> Composer only installs alphas that your project asks for, hence the long list of packages.

Then enable it in `phpspec.yml`:

```yaml
extensions:
    Memio\SpecGen\MemioSpecGenExtension: ~
```

> **Version guide**:
>
> * using phpspec 7 and PHP 8.1 to 8.3? Then use spec-gen v0.12
> * using phpspec 6 and PHP 8.0? Then use spec-gen v0.11
> * using phpspec 6 and PHP 7? Then use spec-gen v0.10
> * using phpspec 5? Then use spec-gen v0.9
> * using phpspec 4? Then use spec-gen v0.8
> * using phpspec 3 and PHP 7? Then use spec-gen v0.7
> * using phpspec 3 and PHP 5.6? Then use spec-gen v0.6
> * using phpspec 2? Then use spec-gen v0.4

## Full example

Let's write the following specification:

```php
<?php

namespace spec\Vendor\Project;

use Vendor\Project\Service\Filesystem;
use Vendor\Project\File;
use PhpSpec\ObjectBehavior;

class TextEditorSpec extends ObjectBehavior
{
    const FILENAME = '/tmp/file.txt';
    const FORCE_FILE_CREATION = true;

    function let(Filesystem $filesystem)
    {
        $this->beConstructedWith($filesystem);
    }

    function it_creates_new_files(File $file, Filesystem $filesystem)
    {
        $filesystem->exists(self::FILENAME)->willReturn(false);
        $filesystem->create(self::FILENAME)->willReturn($file);

        $this->open(self::FILENAME, self::FORCE_FILE_CREATION)->shouldBe($file);
    }
}
```

Executing the specifications (`phpspec run`) will generate the following class:

```php
<?php

declare(strict_types=1);

namespace Vendor\Project;

use Vendor\Project\Service\Filesystem;

class TextEditor
{
    public function __construct(private readonly Filesystem $filesystem)
    {
    }

    public function open(string $argument1, bool $argument2): File
    {
    }
}
```

Now we can start naming those generic arguments and write the code.

> **Note**: PHP throws a `TypeError` when a method with a return type returns nothing,
> so phpspec reports the example as broken until we write the method's body.

### Return types

SpecGen reads the examples to guess the return type:

| In the examples                                              | Return type         |
|--------------------------------------------------------------|---------------------|
| `$this->getName()->shouldReturn('Arthur')`                   | `string`            |
| `$this->find('Arthur')->shouldReturn($user)`, then `null`    | `?User`             |
| `$this->identify()->shouldReturn('a')`, then `42`            | `string\|int`       |
| `$this->createdAt()->shouldHaveType(DateTimeImmutable::class)` | `DateTimeImmutable` |
| `$this->with('x')->shouldReturn($this)`                      | `static`            |
| `$this->add($user)`                                          | `void`              |
| anything it can't guess from                                 | `mixed`             |

If a method returns something that no example checks, its return type will be `void`:
fluent setters are a common case, and need fixing by hand.

## Want to know more?

You can see the current and past versions using one of the following:

* the `git tag` command
* the [releases page on Github](https://github.com/memio/spec-gen/releases)
* the file listing the [changes between versions](CHANGELOG.md)

And finally some meta documentation:

* [copyright and MIT license](LICENSE)
* [versioning and branching models](VERSIONING.md)
* [contribution instructions](CONTRIBUTING.md)

## Roadmap

* constructor property promotion
* return type hints
* method body (mirror of test method body)
* better scalar argument naming (based on names used in test)
