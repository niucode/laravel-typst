<?php

declare(strict_types=1);

namespace Niucode\Typst;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use JsonException;
use JsonSerializable;
use Niucode\Typst\Exceptions\TypstException;
use stdClass;
use Stringable;

/**
 * Convierte los datos de una plantilla a JSON.
 *
 * Se usa JSON y no los `inputs` de la extensión porque estos entregan un
 * arreglo vacío como diccionario y borran en silencio un texto que no es UTF-8.
 *
 * @internal
 */
final class DataEncoder
{
    private int $values = 0;

    public function __construct(private readonly ?int $maxValues = null) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function encode(array $data): string
    {
        $this->values = 0;

        // Sin datos, la plantilla recibe un diccionario vacío y no una lista.
        $normalized = $data === [] ? new stdClass : $this->normalize($data, '');

        try {
            return json_encode($normalized, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw TypstException::invalidData('no se pudieron convertir a JSON: '.$e->getMessage(), $e);
        }
    }

    private function normalize(mixed $value, string $key): mixed
    {
        if (is_array($value)) {
            foreach ($value as $name => $item) {
                $value[$name] = $this->normalize($item, $key === '' ? (string) $name : "{$key}.{$name}");
            }

            return $value;
        }

        if ($value === null || is_scalar($value) || $value instanceof Bytes) {
            $this->count();

            return $value;
        }

        return match (true) {
            $value instanceof DateTimeInterface => throw TypstException::invalidData("«{$key}» es una fecha: pásala como texto, ya formateada y en su zona horaria"),
            $value instanceof BackedEnum => $this->normalize($value->value, $key),
            $value instanceof stdClass => (object) $this->normalize((array) $value, $key),
            $value instanceof Arrayable => $this->normalize($value->toArray(), $key),
            $value instanceof JsonSerializable => $this->normalize($value->jsonSerialize(), $key),
            $value instanceof Stringable => $this->normalize((string) $value, $key),
            default => throw TypstException::invalidData("«{$key}» es de un tipo no admitido: ".get_debug_type($value)),
        };
    }

    private function count(): void
    {
        if (++$this->values > $this->maxValues && $this->maxValues !== null) {
            throw TypstException::tooManyValues($this->maxValues);
        }
    }
}
