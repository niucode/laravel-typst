<?php

declare(strict_types=1);

namespace Niucode\Typst\Testing;

use ArrayObject;
use Closure;
use Niucode\Typst\Pdf;
use Niucode\Typst\Typst;
use PHPUnit\Framework\Assert;

/**
 * Doble para tests: valida el nombre de la plantilla y los datos, pero no
 * compila. No necesita ext-typst.
 */
final class TypstFake extends Typst
{
    /** @var ArrayObject<int, array{template: string|null, data: array<array-key, mixed>}> Compartido con las copias de `with…()`. */
    private readonly ArrayObject $rendered;

    public function __construct(string $templates)
    {
        parent::__construct($templates);

        $this->rendered = new ArrayObject;
    }

    public function pdf(string $template, array $data = []): Pdf
    {
        $this->path($template);

        return $this->record($template, $data);
    }

    public function pdfFromSource(string $source, array $data = []): Pdf
    {
        return $this->record(null, $data);
    }

    /**
     * @param  (Closure(array<array-key, mixed>): bool)|null  $matches  Recibe los datos con que se pidió el PDF.
     */
    public function assertRendered(string $template, ?Closure $matches = null): void
    {
        $found = array_filter(
            $this->rendered->getArrayCopy(),
            static fn (array $call): bool => $call['template'] === $template && ($matches === null || $matches($call['data'])),
        );

        Assert::assertNotEmpty($found, "No se generó la plantilla «{$template}» con los datos esperados.");
    }

    public function assertRenderedCount(int $count): void
    {
        Assert::assertCount($count, $this->rendered);
    }

    public function assertNothingRendered(): void
    {
        $this->assertRenderedCount(0);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function record(?string $template, array $data): Pdf
    {
        $this->encode($data);
        $this->rendered->append(['template' => $template, 'data' => $data]);

        return new Pdf('%PDF-fake', 1);
    }
}
