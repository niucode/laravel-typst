<?php

declare(strict_types=1);

namespace Niucode\Typst\Exceptions;

use RuntimeException;
use Throwable;

/**
 * El mensaje no incluye el detalle de Typst, que puede citar datos del
 * documento: ese va en {@see self::$diagnostics} y en la excepción previa.
 */
final class TypstException extends RuntimeException
{
    /** @var list<string> Cada error como `archivo:línea:columna: mensaje`. */
    public private(set) array $diagnostics = [];

    public static function missingExtension(): self
    {
        return new self('No está ext-typst: instala la extensión o ejecuta «php artisan typst:install».');
    }

    public static function invalidName(string $template): self
    {
        return new self("«{$template}» no es un nombre de plantilla válido.");
    }

    public static function notFound(string $template, string $path): self
    {
        return new self("No existe la plantilla «{$template}» ({$path}).");
    }

    public static function invalidData(string $reason, ?Throwable $previous = null): self
    {
        return new self("Datos no válidos para la plantilla: {$reason}.", 0, $previous);
    }

    public static function tooManyValues(int $max): self
    {
        return new self("El documento supera el máximo de {$max} valores. Genéralo en una cola y sube el límite con withMaxValues().");
    }

    public static function process(string $subject, Throwable $cause): self
    {
        return new self("Falló el proceso que genera el PDF con {$subject}.", 0, $cause);
    }

    /**
     * @param  list<string>  $diagnostics
     */
    public static function compilation(string $subject, array $diagnostics, Throwable $cause): self
    {
        $detail = $diagnostics === [] ? $cause : new RuntimeException(implode("\n", $diagnostics), 0, $cause);

        $exception = new self("No se pudo generar el PDF con {$subject}.", 0, $detail);
        $exception->diagnostics = $diagnostics;

        return $exception;
    }
}
