<?php

declare(strict_types=1);

namespace Niucode\Typst\Engine;

use Niucode\Typst\Exceptions\TypstException;
use Throwable;
use Typst\Compiler;
use Typst\Diagnostic\Diagnostic;
use Typst\Inspector;
use Typst\PdfOptions;
use Typst\World;

/**
 * Compila en este mismo proceso, con ext-typst.
 *
 * @internal
 */
final class ExtensionEngine implements Engine
{
    private ?Compiler $compiler = null;

    /**
     * @param  list<non-empty-string>  $fonts
     */
    public function __construct(
        private readonly string $templates,
        private readonly array $fonts,
    ) {}

    public function render(Job $job): array
    {
        if (! extension_loaded('typst')) {
            throw TypstException::missingExtension();
        }

        $compiler = $this->compiler();
        $inputs = ['data' => $job->data];

        try {
            $document = $job->path === null
                ? $compiler->compileString($job->source, $inputs)
                : $compiler->compileFile($job->path, $inputs);

            return [
                'pdf' => $document->toPdf(new PdfOptions(tagged: $job->tagged))->bytes(),
                'pages' => $document->pageCount(),
            ];
        } catch (Throwable $e) {
            throw TypstException::compilation($job->subject, $this->diagnostics($compiler, $job, $inputs), $e);
        } finally {
            // Typst retiene lo usado por los últimos documentos, y
            // memory_get_usage() no lo ve: sin esto, un worker crece con cada
            // informe grande.
            $compiler->clearCache();
        }
    }

    /**
     * @param  array{data: string}  $inputs
     * @return list<string>
     */
    private function diagnostics(Compiler $compiler, Job $job, array $inputs): array
    {
        try {
            $inspector = new Inspector($compiler->getWorld());
            $result = $job->path === null
                ? $inspector->inspectString($job->source, $inputs)
                : $inspector->inspectFile($job->path, $inputs);

            return array_map(self::describe(...), $result->errors());
        } catch (Throwable) {
            return [];
        }
    }

    private static function describe(Diagnostic $error): string
    {
        $span = $error->span();
        $location = $span === null ? '' : "{$span->file()}:{$span->line()}:{$span->column()}: ";
        $hints = array_map(static fn (string $hint): string => " (sugerencia: {$hint})", $error->hints());

        return $location.$error->message().implode('', $hints);
    }

    private function compiler(): Compiler
    {
        return $this->compiler ??= new Compiler(new World(
            template_dir: is_dir($this->templates) ? $this->templates : null,
            font_dirs: $this->fonts,
        ));
    }
}
