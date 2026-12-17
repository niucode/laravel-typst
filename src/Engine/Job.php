<?php

declare(strict_types=1);

namespace Niucode\Typst\Engine;

/**
 * Un documento por generar: una plantilla o código Typst, nunca ambos.
 *
 * @internal
 */
final readonly class Job
{
    private function __construct(
        public string $subject,
        public string $data,
        public bool $tagged,
        public ?string $path = null,
        public string $source = '',
    ) {}

    public static function file(string $template, string $path, string $data, bool $tagged): self
    {
        return new self("la plantilla «{$template}»", $data, $tagged, path: $path);
    }

    public static function source(string $source, string $data, bool $tagged): self
    {
        return new self('el código Typst', $data, $tagged, source: $source);
    }
}
