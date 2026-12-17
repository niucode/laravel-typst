<?php

declare(strict_types=1);

namespace Niucode\Typst\Engine;

use Niucode\Typst\Exceptions\TypstException;
use RuntimeException;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Compila en un proceso PHP aparte que carga ext-typst solo para ese documento,
 * sin que esté instalada en el servidor.
 *
 * @internal
 */
final readonly class ProcessEngine implements Engine
{
    private const string SCRIPT = __DIR__.'/../../bin/render.php';

    /**
     * @param  list<non-empty-string>  $fonts
     * @param  string  $extension  Ruta del binario de ext-typst.
     * @param  string|null  $php  PHP de consola, de la misma versión que este; null lo busca.
     */
    public function __construct(
        private string $templates,
        private array $fonts,
        private string $extension,
        private ?string $php = null,
        private ?float $timeout = null,
    ) {}

    public function render(Job $job): array
    {
        if (! is_file($this->extension)) {
            throw TypstException::missingExtension();
        }

        try {
            $process = new Process(
                [...self::command($this->extension, $this->php), self::SCRIPT],
                input: serialize([
                    'templates' => $this->templates,
                    'fonts' => $this->fonts,
                    'job' => $job,
                ]),
                timeout: $this->timeout,
            );
            $process->run();

            $result = $process->isSuccessful()
                ? unserialize($process->getOutput(), ['allowed_classes' => false])
                : throw new RuntimeException("Código {$process->getExitCode()}: ".trim($process->getErrorOutput()));

            if (! is_array($result)) {
                throw new RuntimeException('Respuesta incompleta.');
            }
        } catch (Throwable $e) {
            throw TypstException::process($job->subject, $e);
        }

        /** @var array{pdf: string, pages: int}|array{diagnostics: list<string>, cause: string} $result */
        return isset($result['pdf'])
            ? $result
            : throw TypstException::compilation($job->subject, $result['diagnostics'], new RuntimeException($result['cause']));
    }

    /**
     * Sin php.ini (`-n`): arranca antes y no choca con otra copia de la extensión.
     *
     * @return list<string>
     */
    public static function command(string $extension, ?string $php = null): array
    {
        return [
            $php ?? self::findPhp(), '-n',
            '-d', 'extension="'.$extension.'"',
            '-d', 'memory_limit='.ini_get('memory_limit'),
            '-d', 'display_errors=stderr',
        ];
    }

    private static function findPhp(): string
    {
        // En PHP-FPM, `php` puede ser otra versión, o no estar en el PATH.
        if (PHP_SAPI !== 'cli') {
            $version = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;

            foreach ([PHP_BINDIR."/php{$version}", dirname(PHP_BINARY).'/php'] as $php) {
                if (is_executable($php)) {
                    return $php;
                }
            }
        }

        return (new PhpExecutableFinder)->find(false)
            ?: throw new RuntimeException('No se encontró PHP de consola: indica su ruta en TYPST_PHP_BINARY.');
    }
}
