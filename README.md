# laravel-typst

English | [Español](README.es.md)

Generate PDFs in Laravel from [Typst](https://typst.app) templates, using the [ext-typst](https://github.com/carthage-software/ext-typst) extension: no browser and no external service.

It suits reports with long tables, where dompdf is slow or runs out of memory. Blade views are not reused: each report is written in Typst.

## Installation

Requires PHP 8.4 or later and Laravel 13:

```bash
composer require niucode/laravel-typst
```

Composer asks whether you trust the package's plugin. Once you accept, every `composer install` or `update` checks whether PHP has `ext-typst` 0.6 and downloads its binary if it is missing.

To install without prompts, for example in CI, allow the plugin first. Otherwise Composer stops with an error:

```bash
composer config allow-plugins.niucode/laravel-typst true
```

With `false` instead of `true`, the package is installed without the plugin and you download the binary yourself.

| System | amd64 (x86_64) | ARM64 |
|---|---|---|
| Linux, including Alpine | Yes | Yes |
| macOS | No | Yes |
| Windows | No | No |

On Linux amd64, the `ext-typst` 0.6.0 binary requires glibc 2.43 or later, as in Ubuntu 26.04: it does not load on Ubuntu 24.04. On ARM64, glibc 2.35 is enough.

On Alpine, PHP 8.4 and 8.5 only have non-ZTS binaries; PHP 8.6 only has ZTS ones.

### With the extension installed in PHP

This is the fastest option, and the best one for generating many documents. When it is installed, the package uses it and downloads nothing:

```bash
pie install carthage-software/ext-typst
```

### With the downloaded binary

Each PDF is generated in a separate PHP process, which adds a few tens of milliseconds per document. It requires `proc_open` and a command-line PHP of the same version as the site's; if it is not found, set its path in `TYPST_PHP_BINARY`.

The binary matches the PHP version and the system, is verified against its SHA-256 checksum, and is stored in `storage/app/typst`. You can also download it yourself:

```bash
php artisan typst:install
```

A failed download does not stop Composer; it only shows a warning. Run the command when deploying in these cases:

- To stop the deployment if the binary is missing: the command does exit with an error.
- If `vendor/` is built on another machine.
- If the command-line PHP has the extension but the site's PHP does not; in that case, with `--force`.

When the PHP or `ext-typst` version changes, the previous binary (about 41 MB) is kept, because another release of the site may still be using it. To delete all of them except the one for the PHP running the command, once the deployment is finished:

```bash
php artisan typst:install --prune
```

Do not use it if several PHP versions share the directory.

### Configuration

To change the configuration:

```bash
php artisan vendor:publish --tag=typst-config
```

## Usage

Templates live in `resources/typst`. They read their data like this:

```typst
// resources/typst/reports/cash.typ
#let d = json(bytes(sys.inputs.data))

#set page(paper: "us-letter")
#set text(font: "DejaVu Sans", size: 9pt)

= #d.title

#table(
  columns: (1fr, auto),
  table.header[Description][Amount],
  ..d.rows.flatten(),
)
```

Dots in the name are directories:

```php
use Niucode\Typst\Facades\Typst;

$pdf = Typst::pdf('reports.cash', ['title' => 'Cash book', 'rows' => $rows]);

return $pdf;                          // opens in the browser
return $pdf->download('cash.pdf');    // downloads
Storage::put('cash.pdf', $pdf->contents);
$pdf->pages;                          // number of pages
```

You can also inject `Niucode\Typst\Typst`.

### Data

- Scalars, arrays, collections, models and backed enums are accepted. They arrive as data and are never interpreted as markup.
- Dates are rejected: pass them as text, already formatted and in their time zone.
- Amounts are best formatted in PHP.
- An image outside the templates directory is passed as `new Bytes($contents)` and used with `image(bytes(d.logo))`.

### Typst code generated from PHP

```php
Typst::pdfFromSource('= '.Literal::markup($title));
```

Any interpolated value must go through `Literal`.

## Large reports

`memory_limit` does not account for Typst's memory. As a reference, a table with 6,000 rows and 9 columns uses about 800 MB. For that reason a document accepts up to 20,000 values (`typst.max_values`); an image counts as one.

To exceed the limit, generate the PDF in a queue whose server has enough memory:

```php
Typst::withMaxValues(60_000)->pdf('reports.cash', $data);
```

Memory is released after each document.

## Accessibility

Tagging for screen readers is off, because it can multiply the size of the PDF. Enable it with `typst.tagged` or per document:

```php
Typst::withTags()->pdf('reports.cash', $data);
```

## Errors

The message of `TypstException` is in Spanish and leaves out Typst's details, because they may quote data from the document. They are in `$e->diagnostics`, as `file:line:column: message`, and in the previous exception. Keep in mind that error logs usually include the previous exception too.

## Testing

```php
$typst = Typst::fake();

$this->get('/reports/cash')->assertOk();

$typst->assertRendered('reports.cash', fn (array $data) => $data['title'] === 'Cash book');
```

The fake does not compile, but it does check that the template exists and that the data is valid.

## Fonts

DejaVu Sans and Liberation Sans are included. Add others in `typst.fonts`. System fonts are not used, so the PDF looks the same on every server.

## Development

```bash
composer test
composer analyse
composer format
```

## License

[MIT](LICENSE). The bundled fonts keep their own licenses: [DejaVu](fonts/LICENSE-DejaVu) and [Liberation](fonts/LICENSE-Liberation).
