<?php

declare(strict_types=1);

namespace Niucode\Typst\Tests;

use DateTimeImmutable;
use Niucode\Typst\Exceptions\TypstException;
use Niucode\Typst\Facades\Typst;
use Niucode\Typst\Typst as Renderer;
use PHPUnit\Framework\AssertionFailedError;

final class TypstFakeTest extends TestCase
{
    public function test_registra_lo_que_se_pide_tambien_por_inyeccion_y_con_opciones(): void
    {
        $fake = Typst::fake();
        $fake->assertNothingRendered();

        app(Renderer::class)->withMaxValues(null)->pdf('informes.caja', ['titulo' => 'Caja']);

        $fake->assertRenderedCount(1);
        Typst::assertRendered('informes.caja', fn (array $datos): bool => $datos['titulo'] === 'Caja');

        $this->expectException(AssertionFailedError::class);
        $fake->assertRendered('informes.caja', fn (array $datos): bool => $datos['titulo'] === 'Otro');
    }

    public function test_detecta_una_plantilla_que_no_existe(): void
    {
        Typst::fake();

        $this->expectException(TypstException::class);
        Typst::pdf('informes.otra');
    }

    public function test_detecta_datos_no_validos(): void
    {
        Typst::fake();

        $this->expectException(TypstException::class);
        Typst::pdf('informes.caja', ['fecha' => new DateTimeImmutable]);
    }
}
