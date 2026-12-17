<?php

declare(strict_types=1);

namespace Niucode\Typst;

/**
 * Convierte datos a literales de Typst, para intercalarlos en código generado
 * desde PHP sin que se interpreten como marcado.
 */
final class Literal
{
    /**
     * Para usarlo dentro de marcado: `#"texto"`.
     */
    public static function markup(string $value): string
    {
        return '#'.self::string($value);
    }

    /**
     * Para usarlo en modo código: `"texto"`.
     */
    public static function string(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    public static function bytes(string $contents): string
    {
        // La coma final hace que un solo byte siga siendo un arreglo.
        return $contents === '' ? 'bytes(())' : 'bytes(('.implode(',', array_map(ord(...), str_split($contents))).',))';
    }
}
