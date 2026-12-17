<?php

declare(strict_types=1);

namespace Niucode\Typst\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Niucode\Typst\Engine\Binary;
use Niucode\Typst\Engine\ProcessEngine;
use PharData;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class InstallCommand extends Command
{
    protected $signature = 'typst:install {--force : Descargar aunque ya esté disponible}
        {--cache= : Carpeta donde guardar el zip para otras instalaciones}';

    protected $description = 'Descarga ext-typst para usarla sin instalarla en PHP';

    public function handle(Binary $binary, Factory $http, Filesystem $files): int
    {
        if (! $this->option('force')) {
            if (extension_loaded('typst')) {
                $this->info('ext-typst ya está instalada en PHP: no hace falta descargarla.');

                return self::SUCCESS;
            }

            if ($files->exists($binary->path)) {
                $this->info("ext-typst ya está en {$binary->path}.");

                return self::SUCCESS;
            }
        }

        $checksum = $binary->checksum();

        if ($checksum === null) {
            $this->error('No hay un binario de ext-typst '.Binary::VERSION." para {$binary->platform}.");

            return self::FAILURE;
        }

        // Dentro de la carpeta final, para que el cambio de nombre sea atómico.
        $temporary = dirname($binary->path).'/descarga-'.bin2hex(random_bytes(6));

        try {
            $files->ensureDirectoryExists($temporary);

            $zip = "{$temporary}/ext-typst.zip";
            $this->fetch($binary, $checksum, $zip, $http, $files);

            (new PharData($zip))->extractTo($temporary, $binary->entry());
            $this->check("{$temporary}/{$binary->entry()}");
            // PharData lo extrae con escritura para todos.
            $files->chmod("{$temporary}/{$binary->entry()}", 0644);
            $files->move("{$temporary}/{$binary->entry()}", $binary->path);
        } catch (Throwable $e) {
            $this->error("No se pudo instalar ext-typst: {$e->getMessage()}");

            return self::FAILURE;
        } finally {
            $files->deleteDirectory($temporary);
        }

        $this->info("ext-typst quedó en {$binary->path}.");

        return self::SUCCESS;
    }

    /**
     * Deja en `$zip` el archivo publicado, desde la caché si ya está en ella.
     */
    private function fetch(Binary $binary, string $checksum, string $zip, Factory $http, Filesystem $files): void
    {
        $cache = $this->option('cache');
        $cached = is_string($cache) && $cache !== '' ? "{$cache}/".basename($binary->url()) : null;

        if ($cached !== null && is_file($cached) && hash_file('sha256', $cached) === $checksum) {
            $this->line('Usando ext-typst '.Binary::VERSION." para {$binary->platform} desde la caché.");
            $files->copy($cached, $zip);

            return;
        }

        $this->line('Descargando ext-typst '.Binary::VERSION." para {$binary->platform}…");
        $http->sink($zip)->timeout(300)->get($binary->url())->throw();

        if (! hash_equals($checksum, (string) hash_file('sha256', $zip))) {
            throw new RuntimeException('la suma SHA-256 del archivo descargado no coincide');
        }

        if ($cached !== null) {
            // Sin caché, la instalación igual sirve.
            rescue(function () use ($files, $zip, $cached): void {
                $files->ensureDirectoryExists(dirname($cached));
                $partial = $cached.'.'.bin2hex(random_bytes(6));
                $files->copy($zip, $partial);
                $files->move($partial, $cached);
            }, report: false);
        }
    }

    private function check(string $extension): void
    {
        $process = new Process([
            ...ProcessEngine::command($extension, config('typst.process.php')),
            '-r', 'exit(extension_loaded("typst") ? 0 : 1);',
        ]);

        if ($process->run() !== 0) {
            throw new RuntimeException('PHP no pudo cargarla: '.trim($process->getErrorOutput().$process->getOutput()));
        }
    }
}
