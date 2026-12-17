<?php

declare(strict_types=1);

namespace Niucode\Typst\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Niucode\Typst\Engine\Binary;

final class InstallCommandTest extends TestCase
{
    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->carpeta = sys_get_temp_dir().'/typst-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->carpeta);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);

        parent::tearDown();
    }

    public function test_descarta_una_descarga_que_no_es_la_esperada(): void
    {
        $this->usar('php8.5-x86_64-linux-glibc');
        Http::fake(['github.com/*' => Http::response('otro archivo')]);

        $this->artisan('typst:install --force')
            ->expectsOutputToContain('la suma SHA-256 del archivo descargado no coincide')
            ->assertFailed();

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/0.6.0/php_typst-0.6.0_php8.5-x86_64-linux-glibc.zip'));
        $this->assertSame([], glob($this->carpeta.'/*'));
    }

    public function test_avisa_si_no_hay_binario_para_el_sistema(): void
    {
        $this->usar('php8.5-x86_64-windows-glibc');

        $this->artisan('typst:install --force')
            ->expectsOutputToContain('No hay un binario de ext-typst')
            ->assertFailed();
    }

    public function test_no_descarga_de_nuevo(): void
    {
        File::put($this->usar('php8.5-x86_64-linux-glibc')->path, 'binario');

        $this->artisan('typst:install')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_borra_los_binarios_de_otras_versiones_solo_si_se_pide(): void
    {
        $actual = $this->usar('php8.5-x86_64-linux-glibc')->path;
        $antiguo = $this->carpeta.'/ext-typst-0.5.0-php8.5-x86_64-linux-glibc.so';
        $ajeno = $this->carpeta.'/otra.so';
        array_map(static fn (string $ruta) => File::put($ruta, 'x'), [$actual, $antiguo, $ajeno]);

        $this->artisan('typst:install')->assertSuccessful();
        $this->assertFileExists($antiguo);

        $this->artisan('typst:install --prune')->assertSuccessful();
        $this->assertFileDoesNotExist($antiguo);
        $this->assertFileExists($actual);
        $this->assertFileExists($ajeno);
    }

    public function test_no_borra_nada_si_la_descarga_falla(): void
    {
        $this->usar('php8.5-x86_64-linux-glibc');
        $antiguo = $this->carpeta.'/ext-typst-0.5.0-php8.5-x86_64-linux-glibc.so';
        File::put($antiguo, 'x');
        Http::fake(['github.com/*' => Http::response('otro archivo')]);

        $this->artisan('typst:install --force --prune')->assertFailed();

        $this->assertFileExists($antiguo);
    }

    private function usar(string $plataforma): Binary
    {
        return $this->app->instance(Binary::class, new Binary($this->carpeta, $plataforma));
    }
}
