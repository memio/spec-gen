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

namespace spec\Memio\SpecGen\Marshaller\Service;

use Memio\Model\File;
use Memio\Model\Objekt;
use PhpSpec\ObjectBehavior;

class ClassImporterSpec extends ObjectBehavior
{
    private File $file;
    private string $filename = '';

    function let(): void
    {
        $this->filename = (string) tempnam(sys_get_temp_dir(), 'spec-gen');
        $this->file = (new File($this->filename))->setStructure(new Objekt('Vendor\Project\MyClass'));
    }

    function letGo(): void
    {
        unlink($this->filename);
    }

    function it_leaves_types_that_are_not_classes(): void
    {
        $this->import($this->file, 'string')->shouldBe('string');
        $this->import($this->file, 'int|null')->shouldBe('int|null');
        $this->expectImports([]);
    }

    function it_imports_classes(): void
    {
        $this->import($this->file, 'Vendor\Other\User|null')->shouldBe('Vendor\Other\User|null');
        $this->expectImports(['Vendor\Other\User' => null]);
    }

    function it_gives_an_alias_to_a_class_named_like_the_current_one(): void
    {
        $this->import($this->file, 'Vendor\Other\MyClass')->shouldBe('OtherMyClass');
        $this->expectImports(['Vendor\Other\MyClass' => 'OtherMyClass']);
    }

    function it_gives_an_alias_to_a_class_from_the_global_namespace(): void
    {
        $this->import($this->file, 'MyClass')->shouldBe('BaseMyClass');
    }

    function it_gives_an_alias_when_two_new_classes_have_the_same_name(): void
    {
        $this->import($this->file, 'Vendor\One\User');
        $this->import($this->file, 'Vendor\Two\User')->shouldBe('TwoUser');
        $this->import($this->file, 'Vendor\Two\User')->shouldBe('TwoUser');
        $this->expectImports(['Vendor\One\User' => null, 'Vendor\Two\User' => 'TwoUser']);
    }

    function it_uses_the_names_already_in_the_file(): void
    {
        file_put_contents($this->filename, <<<'PHP'
            <?php
            namespace Vendor\Project;
            use Vendor\One\User;
            use Vendor\{Two\Address as Home, Two\Phone};
            class MyClass { public function a(Sibling $sibling): void {} }
            PHP);

        $this->import($this->file, 'Vendor\One\User')->shouldBe('User');
        $this->import($this->file, 'Vendor\Two\Address')->shouldBe('Home');
        $this->expectImports([]);
        $this->import($this->file, 'Vendor\Two\User')->shouldBe('TwoUser');
        $this->import($this->file, 'Vendor\Three\Phone')->shouldBe('ThreePhone');
        $this->import($this->file, 'Vendor\Two\Sibling')->shouldBe('TwoSibling');
    }

    private function expectImports(array $expected): void
    {
        $imports = [];
        foreach ($this->file->fullyQualifiedNames as $fullyQualifiedName) {
            $imports[$fullyQualifiedName->fullyQualifiedName] = $fullyQualifiedName->alias;
        }
        if ($expected !== $imports) {
            throw new \RuntimeException('Unexpected imports: '.json_encode($imports));
        }
    }
}
