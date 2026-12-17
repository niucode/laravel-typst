# laravel-typst

[English](README.md) | Español

Genera PDF en Laravel con plantillas [Typst](https://typst.app), con la extensión [ext-typst](https://github.com/carthage-software/ext-typst): no hay navegador ni servicio externo.

Conviene para informes con tablas largas, donde dompdf es lento o agota la memoria. Las vistas Blade no se reutilizan: cada informe se escribe en Typst.

## Instalación

Requiere PHP 8.4 o superior y Laravel 13:

```bash
composer require niucode/laravel-typst
```

Composer pregunta si confías en el plugin del paquete. Al aceptarlo, cada `composer install` o `update` comprueba si PHP tiene `ext-typst` 0.6 y, si falta, descarga su binario.

Para instalarlo sin preguntas, por ejemplo en un CI, autoriza antes el plugin. Si no lo haces, Composer se detiene con un error:

```bash
composer config allow-plugins.niucode/laravel-typst true
```

Con `false` en lugar de `true`, el paquete se instala sin el plugin y la descarga se hace a mano.

| Sistema | amd64 (x86_64) | ARM64 |
|---|---|---|
| Linux, incluido Alpine | Sí | Sí |
| macOS | No | Sí |
| Windows | No | No |

En Linux amd64, el binario de `ext-typst` 0.6.0 requiere glibc 2.43 o superior, como la de Ubuntu 26.04: no carga en Ubuntu 24.04. En ARM64 basta con glibc 2.35.

En Alpine con PHP 8.4 y 8.5 solo hay binarios sin ZTS; con PHP 8.6, solo con ZTS.

### Con la extensión instalada en PHP

Es lo más rápido, y conviene para generar muchos documentos. Si está instalada, el paquete la usa y no descarga nada:

```bash
pie install carthage-software/ext-typst
```

### Con el binario descargado

Cada PDF se genera en un proceso PHP aparte, lo que agrega unas decenas de milisegundos por documento. Requiere `proc_open` y PHP de consola de la misma versión que el del sitio; si no se encuentra, indica su ruta en `TYPST_PHP_BINARY`.

El binario corresponde a la versión de PHP y al sistema, se comprueba con su suma SHA-256 y queda en `storage/app/typst`. También se puede descargar a mano:

```bash
php artisan typst:install
```

Un fallo en la descarga no detiene a Composer, solo muestra un aviso. Ejecuta el comando en el despliegue en estos casos:

- Para que el despliegue se detenga si falta el binario: el comando sí termina con error.
- Si `vendor/` se prepara en otra máquina.
- Si el PHP de consola tiene la extensión y el del sitio no; en ese caso, con `--force`.

Al cambiar de versión de PHP o de `ext-typst`, el binario anterior (unos 41 MB) se conserva, porque otra versión del sitio podría estar usándolo. Para borrar todos menos el del PHP que ejecuta el comando, al terminar el despliegue:

```bash
php artisan typst:install --prune
```

No lo uses si varias versiones de PHP comparten la carpeta.

### Configuración

Para cambiar la configuración:

```bash
php artisan vendor:publish --tag=typst-config
```

## Uso

Las plantillas van en `resources/typst`. Leen sus datos así:

```typst
// resources/typst/informes/caja.typ
#let d = json(bytes(sys.inputs.data))

#set page(paper: "us-letter")
#set text(font: "DejaVu Sans", size: 9pt, lang: "es")

= #d.titulo

#table(
  columns: (1fr, auto),
  table.header[Glosa][Monto],
  ..d.filas.flatten(),
)
```

Los puntos del nombre son carpetas:

```php
use Niucode\Typst\Facades\Typst;

$pdf = Typst::pdf('informes.caja', ['titulo' => 'Libro de caja', 'filas' => $filas]);

return $pdf;                          // se abre en el navegador
return $pdf->download('caja.pdf');    // se descarga
Storage::put('caja.pdf', $pdf->contents);
$pdf->pages;                          // cantidad de páginas
```

También se puede inyectar `Niucode\Typst\Typst`.

### Datos

- Se admiten escalares, arreglos, colecciones, modelos y enums con valor. Llegan como datos: nunca se interpretan como marcado.
- Las fechas se rechazan: pásalas como texto, ya formateadas y en su zona horaria.
- Los montos conviene formatearlos en PHP.
- Una imagen que no está en la carpeta de plantillas se pasa con `new Bytes($contenido)` y se usa con `image(bytes(d.logo))`.

### Código Typst generado desde PHP

```php
Typst::pdfFromSource('= '.Literal::markup($titulo));
```

Todo dato intercalado debe pasar por `Literal`.

## Informes grandes

`memory_limit` no cuenta la memoria de Typst. Como referencia, una tabla de 6.000 filas y 9 columnas usa cerca de 800 MB. Por eso un documento admite hasta 20.000 valores (`typst.max_values`); una imagen cuenta como uno.

Para superar el límite, genera el PDF en una cola cuyo servidor tenga memoria suficiente:

```php
Typst::withMaxValues(60_000)->pdf('informes.caja', $datos);
```

La memoria se libera después de cada documento.

## Accesibilidad

El etiquetado para lectores de pantalla está desactivado, porque puede multiplicar el tamaño del PDF. Se activa con `typst.tagged` o por documento:

```php
Typst::withTags()->pdf('informes.caja', $datos);
```

## Errores

`TypstException` no incluye el detalle de Typst en su mensaje, porque puede citar datos del documento. Está en `$e->diagnostics`, como `archivo:línea:columna: mensaje`, y en la excepción previa. Ten en cuenta que los registros de errores suelen incluir también la excepción previa.

## Tests

```php
$typst = Typst::fake();

$this->get('/informes/caja')->assertOk();

$typst->assertRendered('informes.caja', fn (array $datos) => $datos['titulo'] === 'Libro de caja');
```

El doble no compila, pero sí comprueba que la plantilla exista y que los datos sean válidos.

## Fuentes

Incluye DejaVu Sans y Liberation Sans. Las demás se agregan en `typst.fonts`. Las del sistema no se usan, así que el PDF sale igual en todos los servidores.

## Desarrollo

```bash
composer test
composer analyse
composer format
```

## Licencia

[MIT](LICENSE). Las fuentes incluidas conservan las suyas: [DejaVu](fonts/LICENSE-DejaVu) y [Liberation](fonts/LICENSE-Liberation).
