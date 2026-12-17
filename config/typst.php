<?php

return [

    // Carpeta de las plantillas. Typst no puede leer archivos fuera de ella.
    'templates' => resource_path('typst'),

    // Carpetas de fuentes propias, además de DejaVu Sans y Liberation Sans, que
    // vienen con el paquete. Las fuentes del sistema no se usan.
    'fonts' => [],

    // Etiquetado de accesibilidad, para lectores de pantalla. Aumenta el tamaño
    // del PDF, sobre todo en tablas largas.
    'tagged' => env('TYPST_TAGGED', false),

    // Máximo de valores (celdas, textos, números) por documento; null lo quita.
    // `memory_limit` no cuenta la memoria de Typst, así que un informe enorme
    // agotaría la del servidor sin que PHP lo detenga.
    'max_values' => env('TYPST_MAX_VALUES', 20000),

    // Solo si ext-typst no está instalada en PHP: cada PDF se genera en un
    // proceso aparte, con el binario que descarga `php artisan typst:install`.
    'process' => [

        // Debe conservarse entre despliegues.
        'directory' => storage_path('app/typst'),

        // PHP de consola, de la misma versión que el del sitio; null lo busca.
        'php' => env('TYPST_PHP_BINARY'),

        // Segundos por documento; null lo quita.
        'timeout' => 120,

    ],

];
