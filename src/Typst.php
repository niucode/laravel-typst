<?php

declare(strict_types=1);

namespace Niucode\Typst;

use Niucode\Typst\Engine\Engine;
use Niucode\Typst\Engine\ExtensionEngine;
use Niucode\Typst\Engine\Job;
use Niucode\Typst\Exceptions\TypstException;

/**
 * Genera PDF a partir de plantillas Typst.
 *
 * Los datos llegan a la plantilla como JSON en `sys.inputs.data`.
 */
class Typst
{
    /** Carpeta de las fuentes que vienen con el paquete. */
    public const string FONTS = __DIR__.'/../fonts';

    private readonly Engine $engine;

    /**
     * @param  string  $templates  Raíz de las plantillas; Typst no lee fuera de ella.
     * @param  Engine|null  $engine  Por defecto, ext-typst con las fuentes del paquete.
     * @param  int|null  $maxValues  Máximo de valores por documento; null lo quita.
     */
    public function __construct(
        private readonly string $templates,
        ?Engine $engine = null,
        private bool $tagged = false,
        private ?int $maxValues = null,
    ) {
        $this->engine = $engine ?? new ExtensionEngine($templates, [self::FONTS]);
    }

    /**
     * Los puntos del nombre son carpetas: `informes.caja` es `informes/caja.typ`.
     *
     * @param  array<array-key, mixed>  $data
     */
    public function pdf(string $template, array $data = []): Pdf
    {
        return $this->render(Job::file($template, $this->path($template), $this->encode($data), $this->tagged));
    }

    /**
     * Para código Typst generado desde PHP. Todo dato que se intercale en él
     * debe pasar por {@see Literal}.
     *
     * @param  array<array-key, mixed>  $data
     */
    public function pdfFromSource(string $source, array $data = []): Pdf
    {
        return $this->render(Job::source($source, $this->encode($data), $this->tagged));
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
     */
    protected function encode(array $data): string
    {
        return (new DataEncoder($this->maxValues))->encode($data);
    }

    private function render(Job $job): Pdf
    {
        $result = $this->engine->render($job);

        return new Pdf($result['pdf'], $result['pages']);
    }
}
