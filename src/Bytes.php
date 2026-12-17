<?php

declare(strict_types=1);

namespace Niucode\Typst;

use JsonSerializable;

/**
 * Contenido binario, como una imagen, para pasarlo entre los datos.
 *
 * En la plantilla se usa con `image(bytes(datos.logo))`.
 */
final readonly class Bytes implements JsonSerializable
{
    public function __construct(private string $contents) {}

    /**
     * @return list<int>
     */
    public function jsonSerialize(): array
    {
        return $this->contents === '' ? [] : array_map(ord(...), str_split($this->contents));
    }
}
