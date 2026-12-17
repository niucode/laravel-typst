<?php

declare(strict_types=1);

namespace Niucode\Typst\Tests;

use Composer\Composer;
use Composer\Config;
use Composer\IO\BufferIO;
use Composer\Script\Event;
use Composer\Script\ScriptEvents;
use Niucode\Typst\Composer\Plugin;
use PHPUnit\Framework\TestCase;

final class ComposerPluginTest extends TestCase
{
    private string $proyecto;

    private string $anterior;

    protected function setUp(): void
    {
        $this->anterior = (string) getcwd();
        $this->proyecto = sys_get_temp_dir().'/typst-'.bin2hex(random_bytes(6));
        mkdir($this->proyecto);
        chdir($this->proyecto);
    }

    protected function tearDown(): void
    {
        chdir($this->anterior);
        @unlink($this->proyecto.'/artisan');
        rmdir($this->proyecto);
    }

    public function test_ejecuta_typst_install(): void
    {
        file_put_contents('artisan', '<?php echo implode(" ", array_slice($argv, 1));');

        $this->assertSame("typst:install --no-interaction --cache=/cache/niucode/laravel-typst\n", $this->ejecutar());
    }

    public function test_un_fallo_avisa_sin_detener_a_composer(): void
    {
        file_put_contents('artisan', '<?php echo "motivo"; exit(1);');

        $salida = $this->ejecutar();

        $this->assertStringContainsString('php artisan typst:install', $salida);
        $this->assertStringContainsString('motivo', $salida);
    }

    public function test_no_hace_nada_fuera_de_una_aplicacion(): void
    {
        $this->assertSame('', $this->ejecutar());
    }

    private function ejecutar(): string
    {
        $io = new BufferIO;
        $config = new Config(false);
        $config->merge(['config' => ['cache-files-dir' => '/cache']]);
        $composer = new Composer;
        $composer->setConfig($config);
        (new Plugin)->install(new Event(ScriptEvents::POST_AUTOLOAD_DUMP, $composer, $io));

        return $io->getOutput();
    }
}
