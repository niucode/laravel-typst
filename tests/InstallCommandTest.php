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

    public function test_descarga_de_nuevo_si_la_cache_esta_danada(): void
    {
        $binario = $this->usar('php8.5-x86_64-linux-glibc');
        $cache = $this->carpeta.'/cache';
        File::makeDirectory($cache);
        File::put($cache.'/'.basename($binario->url()), 'dañado');
        Http::fake(['github.com/*' => Http::response('otro archivo')]);

        $this->artisan("typst:install --force --cache={$cache}")->assertFailed();

        Http::assertSentCount(1);
        $this->assertCount(1, File::files($cache), 'Una descarga no válida no se guarda en la caché.');
        $this->assertFileDoesNotExist($binario->path);
    }

    private function usar(string $plataforma): Binary
    {
        return $this->app->instance(Binary::class, new Binary($this->carpeta, $plataforma));
    }
}
