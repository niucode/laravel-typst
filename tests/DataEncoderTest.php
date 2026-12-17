<?php

declare(strict_types=1);

namespace Niucode\Typst\Tests;

use ArrayIterator;
use DateTimeImmutable;
use Illuminate\Support\Stringable;
use Niucode\Typst\Bytes;
use Niucode\Typst\DataEncoder;
use Niucode\Typst\Exceptions\TypstException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

enum Estado: string
{
    case Pagada = 'pagada';
}

final class DataEncoderTest extends TestCase
{
    public function test_convierte_los_tipos_habituales_de_laravel(): void
    {
        $json = (new DataEncoder)->encode([
            'coleccion' => collect([['a' => Estado::Pagada]]),
            'texto' => new Stringable('Ñuñoa'),
            'monto' => 2.0,
            'lista' => [],
            'mapa' => new stdClass,
            'bytes' => new Bytes("\x00\xff"),
        ]);

        $this->assertSame('{"coleccion":[{"a":"pagada"}],"texto":"Ñuñoa","monto":2.0,"lista":[],"mapa":{},"bytes":[0,255]}', $json);
        $this->assertSame('{}', (new DataEncoder)->encode([]));
    }

    #[DataProvider('datosNoValidos')]
    public function test_rechaza_lo_que_no_se_puede_imprimir_fielmente(mixed $valor, string $mensaje): void
    {
        $this->expectException(TypstException::class);
        $this->expectExceptionMessage($mensaje);

        (new DataEncoder)->encode(['filas' => [['valor' => $valor]]]);
    }

    /** @return array<string, array{mixed, string}> */
    public static function datosNoValidos(): array
    {
        return [
            'fecha' => [new DateTimeImmutable('2025-01-01'), '«filas.0.valor» es una fecha'],
            'objeto' => [new ArrayIterator([]), '«filas.0.valor» es de un tipo no admitido: ArrayIterator'],
            'bytes sueltos' => ["\xff\xfe", 'no se pudieron convertir a JSON'],
            'infinito' => [INF, 'no se pudieron convertir a JSON'],
        ];
    }

    public function test_una_imagen_cuenta_como_un_solo_valor(): void
    {
        $datos = ['logo' => new Bytes(str_repeat('x', 100)), 'titulo' => 'a'];

        $this->assertNotEmpty((new DataEncoder(2))->encode($datos));

        $this->expectExceptionMessage('supera el máximo de 1 valores');
        (new DataEncoder(1))->encode($datos);
    }
}
