# Memio's SpecGen

This extension for [phpspec](http://phpspec.net/) provides a powerful code generator:

* method generation:
    * it inserts method at the end of the class
    * it typehints arguments (uses interface when possible, and `?` if an example passes `null`)
    * it adds a default value to the arguments that some examples leave out
    * it adds a return type, guessed from what the examples expect
    * it names object arguments after their type (strips `Interface` suffix from names)
    * it names scalar and array arguments after the constants and variables used in the examples,
      or `argument` when there are none
    * it returns an empty value (e.g. `return '';`), so phpspec can tell what it expected instead
    * it adds number on names that could collide (e.g. `$argument1, $argument2`)
* constructor generation, same as method except:
    * it inserts constructor at the begining of the class
    * it promotes arguments to `private readonly` properties
    * it puts each argument on its own line
* named constructor generation (`beConstructedThrough()`), same as method except:
    * its return type is `self`
    * it creates the object with its arguments, if the constructor requires as many
* it imports classes in alphabetical order, with an alias when their short name is already used in the file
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
    public function __construct(
        private readonly Filesystem $filesystem,
    ) {
    }

    public function open(string $filename, bool $forceFileCreation): File
    {
    }
}
```

Now we can write the code.

> **Note**: SpecGen doesn't know how to create the `File`, so it leaves the method empty.
> PHP then throws a `TypeError`, and phpspec reports the example as broken until we write the method's body.

### Argument names

phpspec only tells SpecGen the values of the arguments, so it reads their names in the examples:

| In the examples                                                | Argument name      |
|----------------------------------------------------------------|--------------------|
| `$this->check(self::ENCRYPTED_COOKIE)`                         | `$encryptedCookie` |
| `$this->check($encryptedCookie)`                               | `$encryptedCookie` |
| `$this->check(self::INVALID_COOKIE)`, then `self::COOKIE`      | `$cookie`          |
| `$this->check('a3f5')`                                         | `$argument`        |
| `$this->check(self::INVALID_COOKIE)` only                      | `$cookie`          |

When examples use different names, SpecGen picks the most frequent one.
Objects are named after their type.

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
| `$this->add($user)->shouldReturn(null)` in all examples      | `void`              |
| anything it can't guess from                                 | `mixed`             |

The method then returns an empty value of that type, which is an object only for `static`:

| Return type                    | Body             |
|--------------------------------|------------------|
| `string`                       | `return '';`     |
| `int`, `float`                 | `return 0;`, `return 0.0;` |
| `bool`                         | `return false;`  |
| `array`, `iterable`            | `return [];`     |
| `static`                       | `return $this;`  |
| `mixed`, or can be `null`      | `return null;`   |

> **Note**: an example that expects this empty value passes before we've written any code.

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

* method body (mirror of test method body)
