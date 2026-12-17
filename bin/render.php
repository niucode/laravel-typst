<?php

declare(strict_types=1);

/*
 * Proceso hijo de ProcessEngine: recibe un documento por la entrada estándar y
 * devuelve el PDF, o los errores, por la salida estándar.
 */

use Niucode\Typst\Engine\ExtensionEngine;
use Niucode\Typst\Engine\Job;
use Niucode\Typst\Exceptions\TypstException;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

if (! extension_loaded('typst')) {
    fwrite(STDERR, 'No se pudo cargar ext-typst en PHP '.PHP_VERSION.' ('.PHP_BINARY.').');
    exit(1);
}

// Sin el autoload de Composer, que cargaría los archivos de toda la aplicación.
require __DIR__.'/../src/Exceptions/TypstException.php';
require __DIR__.'/../src/Engine/Engine.php';
require __DIR__.'/../src/Engine/Job.php';
require __DIR__.'/../src/Engine/ExtensionEngine.php';

/** @var array{templates: string, fonts: list<non-empty-string>, job: Job} $request */
$request = unserialize((string) stream_get_contents(STDIN), ['allowed_classes' => [Job::class]]);

try {
    $result = (new ExtensionEngine($request['templates'], $request['fonts']))->render($request['job']);
} catch (TypstException $e) {
    $cause = $e->getPrevious();
    $result = [
        'diagnostics' => $e->diagnostics,
        'cause' => ($cause?->getPrevious() ?? $cause ?? $e)->getMessage(),
    ];
}

fwrite(STDOUT, serialize($result));
