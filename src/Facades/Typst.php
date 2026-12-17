<?php

declare(strict_types=1);

namespace Niucode\Typst\Facades;

use Illuminate\Support\Facades\Facade;
use Niucode\Typst\Pdf;
use Niucode\Typst\Testing\TypstFake;
use Niucode\Typst\Typst as Renderer;

/**
 * @method static Pdf pdf(string $template, array<array-key, mixed> $data = [])
 * @method static Pdf pdfFromSource(string $source, array<array-key, mixed> $data = [])
 * @method static Renderer withMaxValues(?int $maxValues)
 * @method static Renderer withTags(bool $tagged = true)
 * @method static void assertRendered(string $template, ?\Closure $matches = null)
 * @method static void assertRenderedCount(int $count)
 * @method static void assertNothingRendered()
 *
 * @see Renderer
 * @see TypstFake
 */
final class Typst extends Facade
{
    /**
     * Registra lo que se pide generar sin compilarlo.
     */
    public static function fake(): TypstFake
    {
        $fake = new TypstFake((string) config('typst.templates'));
        self::swap($fake);

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return Renderer::class;
    }
}
