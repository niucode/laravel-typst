<?php

declare(strict_types=1);

namespace Niucode\Typst\Tests;

use Niucode\Typst\TypstServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function getPackageProviders($app): array
    {
        return [TypstServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('typst.templates', __DIR__.'/plantillas');
    }
}
