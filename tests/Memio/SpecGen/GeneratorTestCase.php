<?php

declare(strict_types=1);

/*
 * This file is part of the Memio project.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Memio\SpecGen;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

class GeneratorTestCase extends TestCase
{
    use ProphecyTrait;

    protected function getFixtureFilename(): string
    {
        $path = $this->getPath();
        $method = $this->getMethod();
        $skeletonFilename = __DIR__.'/../../../fixtures/skeleton/'.$path.'/'.$method.'.txt';
        $filename = __DIR__.'/../../../fixtures/actual/'.$path.'/'.$method.'.txt';
        if (file_exists($filename)) {
            unlink($filename);
        }
        copy($skeletonFilename, $filename);

        return $filename;
    }

    protected function getSpecFilename(): string
    {
        return __DIR__.'/../../../fixtures/spec/'.$this->getPath().'/'.$this->getMethod().'.txt';
    }

    protected function assertExpectedCode(string $actualFilename): void
    {
        $expectedFilename = __DIR__.'/../../../fixtures/expected/'.$this->getPath().'/'.$this->getMethod().'.txt';

        $this->assertFileEquals($expectedFilename, $actualFilename);
    }

    private function getPath(): string
    {
        $trace = debug_backtrace();
        $testFqcn = $trace[2]['class'];
        $type = substr($testFqcn, strlen('Memio\SpecGen\Tests\Generator\\'));

        return str_replace('\\', '/', $type);
    }

    private function getMethod(): string
    {
        $trace = debug_backtrace();

        return $trace[2]['function'];
    }
}
