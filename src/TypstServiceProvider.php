<?php

declare(strict_types=1);

namespace Niucode\Typst;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class TypstServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/typst.php', 'typst');

        $this->app->singleton(Typst::class, static function (Application $app): Typst {
            /** @var array{templates: string, fonts: list<non-empty-string>, tagged: bool, max_values: int|string|null} $config */
            $config = $app->make('config')->get('typst');

            return new Typst(
                templates: $config['templates'],
                fonts: $config['fonts'],
                tagged: (bool) $config['tagged'],
                maxValues: $config['max_values'] === null ? null : (int) $config['max_values'],
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/typst.php' => config_path('typst.php')], 'typst-config');
        }
    }
}
