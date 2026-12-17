<?php

declare(strict_types=1);

namespace Niucode\Typst\Tests;

use Illuminate\Support\Facades\Route;
use Niucode\Typst\Bytes;
use Niucode\Typst\Exceptions\TypstException;
use Niucode\Typst\Facades\Typst;
use Niucode\Typst\Literal;
use PHPUnit\Framework\Attributes\DataProvider;

final class TypstTest extends TestCase
{
    private const array DATOS = ['titulo' => 'Caja #1 *año*', 'filas' => [['Venta', '1.000'], ['Compra', '500']]];

    public function test_genera_un_pdf_con_sus_datos(): void
    {
        $pdf = Typst::pdf('informes.caja', self::DATOS);

        $this->assertStringStartsWith('%PDF-', $pdf->contents);
        $this->assertSame(1, $pdf->pages);
    }

    public function test_una_lista_vacia_y_una_imagen_llegan_utilizables(): void
    {
        $logo = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($logo);
        $png = (string) ob_get_clean();

        $pdf = Typst::pdf('informes.caja', ['titulo' => 'Vacío', 'filas' => [], 'logo' => new Bytes($png)]);

        $this->assertStringContainsString('/Subtype/Image', preg_replace('/\s+/', '', $pdf->contents) ?? '');
    }

    public function test_los_datos_llegan_como_datos_y_no_como_marcado(): void
    {
        try {
            Typst::pdf('muestra', ['texto' => '#panic() *x*', 'vacio' => [], 'monto' => 1.0]);
            $this->fail('La plantilla debía abortar.');
        } catch (TypstException $e) {
            $this->assertStringContainsString('texto: "#panic() *x*", vacio: (), monto: 1.0', str_replace('\\', '', $e->diagnostics[0]));
        }
    }

    public function test_un_error_dice_donde_esta_sin_exponerlo_en_el_mensaje(): void
    {
        try {
            Typst::pdf('rota');
            $this->fail('La plantilla debía fallar.');
        } catch (TypstException $e) {
            $this->assertSame('No se pudo generar el PDF con la plantilla «rota».', $e->getMessage());
            $this->assertStringContainsString('rota.typ:3:', $e->diagnostics[0]);
            $this->assertSame($e->diagnostics[0], $e->getPrevious()?->getMessage());
        }

        $this->assertSame(1, Typst::pdf('informes.caja', self::DATOS)->pages, 'Un error no deja inservible el compilador.');
    }

    #[DataProvider('nombresNoValidos')]
    public function test_rechaza_un_nombre_que_sale_de_la_carpeta(string $nombre): void
    {
        $this->expectException(TypstException::class);
        $this->expectExceptionMessage('no es un nombre de plantilla válido');

        Typst::pdf($nombre);
    }

    /** @return list<array{string}> */
    public static function nombresNoValidos(): array
    {
        return [['../config'], ['informes/caja'], ['..'], [''], ["caja\n"]];
    }

    public function test_avisa_si_la_plantilla_no_existe(): void
    {
        $this->expectExceptionMessage('No existe la plantilla «informes.otra»');

        Typst::pdf('informes.otra');
    }

    public function test_el_limite_de_valores_se_puede_levantar_por_documento(): void
    {
        config(['typst.max_values' => 4]);

        $this->assertSame(1, Typst::withMaxValues(null)->pdf('informes.caja', self::DATOS)->pages);

        $this->expectExceptionMessage('supera el máximo de 4 valores');
        Typst::pdf('informes.caja', self::DATOS);
    }

    public function test_el_etiquetado_esta_desactivado_por_defecto(): void
    {
        $this->assertStringNotContainsString('StructTreeRoot', Typst::pdf('informes.caja', self::DATOS)->contents);
        $this->assertStringContainsString('StructTreeRoot', Typst::withTags()->pdf('informes.caja', self::DATOS)->contents);
    }

    public function test_el_codigo_generado_desde_php_usa_literales(): void
    {
        $texto = 'C:\\dir "x" #panic() $';
        $fuente = '#assert.eq('.Literal::string($texto).', json(bytes(sys.inputs.data)).t)'."\n"
            .Literal::markup($texto)."\n"
            .'#assert.eq('.Literal::bytes('A').', bytes("A"))'."\n"
            .'#assert.eq('.Literal::bytes('').', bytes(""))';

        $this->assertSame(1, Typst::pdfFromSource($fuente, ['t' => $texto])->pages);
    }

    public function test_no_retiene_memoria_entre_documentos(): void
    {
        $generar = function (int $n): int {
            Typst::pdf('informes.caja', ['titulo' => "Informe {$n}", 'filas' => array_map(static fn (int $i): array => ["Fila {$i} del informe {$n}", (string) ($i * $n)], range(1, 2000))]);
            preg_match('/VmRSS:\s+(\d+)/', (string) file_get_contents('/proc/self/status'), $m);

            return intdiv((int) $m[1], 1024);
        };

        $generar(1);
        $segundo = $generar(2);

        for ($n = 3; $n <= 7; $n++) {
            $ultimo = $generar($n);
        }

        $this->assertLessThan($segundo + 40, $ultimo);
    }

    public function test_se_responde_en_linea_o_como_descarga(): void
    {
        Route::get('/ver', static fn () => Typst::pdf('informes.caja', self::DATOS));
        Route::get('/descargar', static fn () => Typst::pdf('informes.caja', self::DATOS)->download('Año 50%/caja.pdf'));

        $this->get('/ver')->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=documento.pdf');

        $this->assertStringStartsWith(
            'attachment; filename="Ano 50-caja.pdf"; filename*=utf-8\'\'A%C3%B1o',
            (string) $this->get('/descargar')->assertOk()->headers->get('content-disposition'),
        );
    }
}
