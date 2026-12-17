<?php

declare(strict_types=1);

namespace Niucode\Typst\Tests;

use Niucode\Typst\Engine\Binary;
use Niucode\Typst\Engine\Engine;
use Niucode\Typst\Engine\ProcessEngine;
use Niucode\Typst\Exceptions\TypstException;
use Niucode\Typst\Facades\Typst;
use Niucode\Typst\Typst as Renderer;

/**
 * Los mismos casos que con la extensión, pero en un proceso aparte.
 */
final class TypstProcessTest extends TypstTest
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->usarProceso($app, self::extension($app));
    }

    public function test_avisa_si_falta_el_binario(): void
    {
        $this->usarProceso($this->app, '/no/existe.so');

        $this->expectExceptionMessage('php artisan typst:install');
        Typst::pdf('informes.caja', ['titulo' => 'Caja', 'filas' => []]);
    }

    public function test_un_binario_que_no_carga_deja_el_motivo_en_la_excepcion_previa(): void
    {
        $this->usarProceso($this->app, __FILE__);

        try {
            Typst::pdf('informes.caja', ['titulo' => 'Caja', 'filas' => []]);
            $this->fail('El proceso debía fallar.');
        } catch (TypstException $e) {
            $this->assertSame('Falló el proceso que genera el PDF con la plantilla «informes.caja».', $e->getMessage());
            $this->assertStringContainsString('No se pudo cargar ext-typst en PHP', (string) $e->getPrevious()?->getMessage());
        }
    }

    public function test_corta_un_documento_que_supera_el_tiempo(): void
    {
        $this->usarProceso($this->app, self::extension($this->app), 0.001);

        $this->expectExceptionMessage('Falló el proceso que genera el PDF');
        Typst::pdf('informes.caja', ['titulo' => 'Caja', 'filas' => []]);
    }

    private function usarProceso($app, string $extension, ?float $timeout = 60): void
    {
        $app->forgetInstance(Renderer::class);
        Typst::clearResolvedInstances();
        $app->instance(Engine::class, new ProcessEngine(__DIR__.'/plantillas', [Renderer::FONTS], $extension, timeout: $timeout));
    }

    private static function extension($app): string
    {
        $instalada = ini_get('extension_dir').'/typst.so';

        return is_file($instalada) ? $instalada : Binary::current(storage_path('app/typst'))->path;
    }
}
