# CHANGELOG

## 0.12.0-alpha6: Named constructors, loops, shorter argument names

* fixed named constructors which called the constructor without its arguments, when both are generated together
* argument types are now also guessed from the arrays that examples loop on, or `mixed` when they can't be read
* argument names no longer start with a word describing the example, e.g. `self::INVALID_COOKIE` gives `$cookie`

## 0.12.0-alpha5: Types and default values from all examples

* arguments can now be `null` when an example passes `null`, e.g. `?array $options`
* `null` arguments are now type hinted from the values of the other examples, instead of `mixed`
* arguments now have a union type when examples pass different ones, e.g. `float|string $value`
* arguments that some examples leave out now have a default value, e.g. `int $priority = 0`
* methods which are always expected to return `null` now have the `void` return type, instead of `mixed`
* imports are now inserted in alphabetical order
* fixed imports, properties and a message added for a constructor or method that the class already has
* fixed constructors not generated when phpspec had already added an empty private one, for a named constructor

## 0.12.0-alpha4: Trailing commas, multiline constructors

* added a comma after the last argument, when arguments are on many lines
* constructors with arguments now always have each one on its own line

## 0.12.0-alpha3: Argument names and default returns

* scalar and array arguments are now named after the constants and variables used in the specification,
  e.g. `$this->check(self::ENCRYPTED_COOKIE)` gives `string $encryptedCookie`
* generated methods now return an empty value (e.g. `return '';`), so phpspec tells what it expected
  instead of reporting a `TypeError`, except for the ones that return an object
* allowed all Symfony Event Dispatcher 5.4, 6.x and 7.x versions

## 0.12.0-alpha2: Tested on a real project

* allowed nikic/php-parser 4.18, which other dependencies can require (e.g. psysh 0.11)
* fixed methods inserted a second time when phpspec had already generated them as named constructors
* added argument types and `: self` to generated named constructors (`beConstructedThrough()`)
* classes with the same short name are now imported with an alias,
  e.g. `use Vendor\Other\MyClass as OtherMyClass;`
* return types are now also guessed from PHP functions, e.g. `shouldReturn(array_merge(...))`
* return types are now the class rather than `object`, when an example gives the class
  and another one uses the object's methods or properties

## 0.12.0-alpha1: Return types, promoted properties, strict types

Generated code:

* added return types to methods, guessed from what the examples expect
* constructor arguments are now promoted to `private readonly` properties,
  except for `callable` ones (not allowed by PHP) and properties the class already has
* added `declare(strict_types=1)` to classes (phpspec's custom class template is still used if there is one)
* fixed strings that are also function names (e.g. `'end'`), which were type hinted as `callable`
* `null` arguments are now type hinted as `mixed`

Upgraded requirements:

* Memio 4.0 (alpha)
* PHP 8.1
* phpspec 7.6 (which supports PHP up to 8.3)
* Redaktilo 2.1
* Symfony Event Dispatcher 5.4, 6.4 or 7.4
* added nikic/php-parser 5

Removed the Composer security bypass, Twig 3.32.1 can be installed with PHP 8.1.

## 0.11.0: Memio 3, PHP 8.0

Upgraded requirements:

* Memio 3.0 (with memio/twig-template-engine 3.0.4)
* PHP 8.0

## 0.10.1: phpspec 6.3, PHP 7.2 to 8.0

Upgraded requirements:

* phpspec 6.3
* PHP 7.2 to PHP 8.0

## 0.10.0: Symfony 5, phpspec 6, PHP 7.2

Upgraded requirements:

* Symfony 5
* phpspec 6.1
* PHP 7.2

## 0.9.0: phpspec 5

Upgraded phpspec to v5.0@rc, meaning:

* phpspec v4 support was dropped
* PHP 7.0 support was dropped
* Symfony 2.7, 3.0, 3.1, 3.2 and 3.3 was dropped
* added usage of void return type
* added usage of constant visibility

## 0.8.5: Normalized float to double

Normalization from float to double, thanks to @ItsKelsBoys

## 0.8.4: PHP 7.2 support

Thanks to @roukmoute for adding PHP 7.2 support

## 0.8.3: Fixed float arguments

Marked float as being a non object type, thanks to @arn0d

## 0.8.2: phpspec 4

Using phpspec 4.0 stable, thanks to @arn0d

## 0.8.1: Memio 2.0

Using Memio 2.0, thanks to @arn0d

## 0.8.0: phpspec 4

Upgraded phpspec to v4.0@rc, meaning:

* phpspec v2 and v3 support was dropped

## 0.7.0: Scalar Type Hints

Upgraded Memio to v2.0@alpha, meaning:

* PHP 5 support was dropped    
* scalar arguments now get type hinted
* maximum method argument line length changed from 120 to 80
* opening curly brace changed to be on the same line as the method
  closing parenthesis, when arguments are on many lines
* properties changed to not have empty lines between them,
  except if they have PHPdoc

## 0.6.2: Re-enabled constructor generator

Constructor generator wasn't registered as a generator in phpspec 3,
du to a missing DI tag.

## 0.6.0, 0.6.1: Upgraded tp phpspec 3.0@beta2

> **BC Break**: since phpspec 3.0@beta2, registering extensions in
> `phpspec.yml` is done as follow:
>
> ```
> extensions:
>     Memio\SpecGen\MemioSpecGenExtension: ~
> ```

> **Note**: `0.6.0` is actually the same as `0.5.0`, due to a git tagging
> typo.

## 0.5.0: Upgraded to phpspec 3.0@beta1

Due to phpspec sharing some common dependencies with SpecGen:

* dropped support for PHP < 5.6
* dropped support for Symfony Event Dispatcher < 2.7

## 0.4.1: Updated dependencies

* added support for PHP 7
* added support for Symfony 3

## 0.4.0: Interface Typehints

* object arguments will now be typehinted against their interface
* object arguments will now be named after their interface (without `Interface` suffix)

## 0.3.0: Constructor generation

* constructor generation, same as method except:
    * it inserts constructor at the begining of the class
    * it inserts properties with initialization for each constructor arguments

## 0.2.0: Use statements

* use statement insertion (for each object argument)

## 0.1.1: Fixed object type hints

* fixed Prophecy test doubles type guessing

## 0.1.0: Method Generation

* method generation:
    * it inserts method at the end of the class
    * it typehints object, array and callable arguments
    * it names object arguments after their type
    * it names scalar arguments after a generic name (`argument`)
    * it adds number on names that could collide (e.g. `$argument1, $argument2`)
