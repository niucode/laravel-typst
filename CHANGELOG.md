# Cambios

## 0.3.0 - sin publicar

- El binario de ext-typst queda en `vendor`, dentro del paquete, y no en `storage/app/typst`. Esa carpeta se puede borrar cuando ninguna versión activa del sitio use la 0.2.
- El zip se guarda en la caché de Composer.
- Se quitan `typst:install --prune` y la opción `typst.process.directory`, que ya no hacen falta.

## 0.2.1 - 2026-12-17

- `typst:install --prune` borra los binarios de otras versiones.
- README en inglés; la versión en español está en `README.es.md`.

## 0.2.0 - 2026-12-17

Un plugin de Composer descarga ext-typst al instalar el paquete, si PHP no la tiene. Al actualizar desde 0.1 hay que autorizarlo: `composer config allow-plugins.niucode/laravel-typst true`.

## 0.1.0 - 2026-12-17

Primera versión: PDF desde plantillas `.typ` o código Typst, respuestas HTTP, límite de valores, errores con ubicación y doble para tests. Funciona con ext-typst instalada o descargada con `typst:install`.
