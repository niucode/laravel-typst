<?php

declare(strict_types=1);

namespace Niucode\Typst;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Niucode\Typst\Console\InstallCommand;
use Niucode\Typst\Engine\Binary;
use Niucode\Typst\Engine\Engine;
use Niucode\Typst\Engine\ExtensionEngine;
use Niucode\Typst\Engine\ProcessEngine;

final class TypstServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/typst.php', 'typst');

        $this->app->singleton(Binary::class, static fn (Application $app): Binary => Binary::current(
            $app->make('config')->string('typst.process.directory'),
        ));

        $this->app->singleton(Engine::class, static function (Application $app): Engine {
            /** @var array{templates: string, fonts: list<non-empty-string>, process: array{php: string|null, timeout: int|float|null}} $config */
            $config = $app->make('config')->get('typst');
            $fonts = [Typst::FONTS, ...$config['fonts']];

            return extension_loaded('typst')
                ? new ExtensionEngine($config['templates'], $fonts)
                : new ProcessEngine(
                    $config['templates'],
                    $fonts,
                    $app->make(Binary::class)->path,
                    $config['process']['php'],
                    $config['process']['timeout'],
                );
        });

        $this->app->singleton(Typst::class, static function (Application $app): Typst {
            /** @var array{templates: string, tagged: bool, max_values: int|string|null} $config */
            $config = $app->make('config')->get('typst');

            return new Typst(
                templates: $config['templates'],
                engine: $app->make(Engine::class),
                tagged: (bool) $config['tagged'],
                maxValues: $config['max_values'] === null ? null : (int) $config['max_values'],
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
            $this->publishes([__DIR__.'/../config/typst.php' => config_path('typst.php')], 'typst-config');
        }
    }
}
