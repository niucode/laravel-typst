<?php

declare(strict_types=1);

namespace Niucode\Typst;

use Closure;
use Niucode\Typst\Exceptions\TypstException;
use Throwable;
use Typst\Compiler;
use Typst\Diagnostic\CompilationResult;
use Typst\Diagnostic\Diagnostic;
use Typst\Document;
use Typst\Inspector;
use Typst\PdfOptions;
use Typst\World;

/**
 * Genera PDF a partir de plantillas Typst.
 *
 * Los datos llegan a la plantilla como JSON en `sys.inputs.data`.
 */
class Typst
{
    private const string FONTS = __DIR__.'/../fonts';

    private ?Compiler $compiler = null;

    /**
     * @param  string  $templates  Raíz de las plantillas; Typst no lee fuera de ella.
     * @param  list<non-empty-string>  $fonts  Carpetas de fuentes, además de las del paquete.
     * @param  int|null  $maxValues  Máximo de valores por documento; null lo quita.
     */
    public function __construct(
        private readonly string $templates,
        private readonly array $fonts = [],
        private bool $tagged = false,
        private ?int $maxValues = null,
    ) {}

    /**
     * Los puntos del nombre son carpetas: `informes.caja` es `informes/caja.typ`.
     *
     * @param  array<array-key, mixed>  $data
     */
    public function pdf(string $template, array $data = []): Pdf
    {
        $path = $this->path($template);
        $inputs = $this->inputs($data);

        return $this->render(
            "la plantilla «{$template}»",
            static fn (Compiler $compiler): Document => $compiler->compileFile($path, $inputs),
            static fn (Inspector $inspector): CompilationResult => $inspector->inspectFile($path, $inputs),
        );
    }

    /**
     * Para código Typst generado desde PHP. Todo dato que se intercale en él
     * debe pasar por {@see Literal}.
     *
     * @param  array<array-key, mixed>  $data
     */
    public function pdfFromSource(string $source, array $data = []): Pdf
    {
        $inputs = $this->inputs($data);

        return $this->render(
            'el código Typst',
            static fn (Compiler $compiler): Document => $compiler->compileString($source, $inputs),
            static fn (Inspector $inspector): CompilationResult => $inspector->inspectString($source, $inputs),
        );
    }

    public function withMaxValues(?int $maxValues): static
    {
        $copy = clone $this;
        $copy->maxValues = $maxValues;

        return $copy;
    }

    public function withTags(bool $tagged = true): static
    {
        $copy = clone $this;
        $copy->tagged = $tagged;

        return $copy;
    }

    protected function path(string $template): string
    {
        if (preg_match('/\A[\w-]+(\.[\w-]+)*\z/', $template) !== 1) {
            throw TypstException::invalidName($template);
        }

        $path = $this->templates.'/'.str_replace('.', '/', $template).'.typ';

        return is_file($path) ? $path : throw TypstException::notFound($template, $path);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array{data: string}
     */
    protected function inputs(array $data): array
    {
        return ['data' => (new DataEncoder($this->maxValues))->encode($data)];
    }

    /**
     * @param  Closure(Compiler): Document  $compile
     * @param  Closure(Inspector): CompilationResult  $inspect
     */
    private function render(string $subject, Closure $compile, Closure $inspect): Pdf
    {
        if (! extension_loaded('typst')) {
            throw TypstException::missingExtension();
        }

        $compiler = $this->compiler();

        try {
            $document = $compile($compiler);

            return new Pdf(
                $document->toPdf(new PdfOptions(tagged: $this->tagged))->bytes(),
                $document->pageCount(),
            );
        } catch (Throwable $e) {
            throw TypstException::compilation($subject, $this->diagnostics($compiler, $inspect), $e);
        } finally {
            // Typst retiene lo usado por los últimos documentos, y
            // memory_get_usage() no lo ve: sin esto, un worker crece con cada
            // informe grande.
            $compiler->clearCache();
        }
    }

    /**
     * @param  Closure(Inspector): CompilationResult  $inspect
     * @return list<string>
     */
    private function diagnostics(Compiler $compiler, Closure $inspect): array
    {
        try {
            return array_map(self::describe(...), $inspect(new Inspector($compiler->getWorld()))->errors());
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
            font_dirs: [self::FONTS, ...$this->fonts],
        ));
    }
}
