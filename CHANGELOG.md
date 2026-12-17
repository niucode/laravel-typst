# Cambios

## 0.2.1 - sin publicar

- `typst:install --prune` borra los binarios de otras versiones.
- README en inglés; la versión en español está en `README.es.md`.

## 0.2.0 - 2026-12-17

Un plugin de Composer descarga ext-typst al instalar el paquete, si PHP no la tiene. Al actualizar desde 0.1 hay que autorizarlo: `composer config allow-plugins.niucode/laravel-typst true`.

## 0.1.0 - 2026-12-17

Primera versión: PDF desde plantillas `.typ` o código Typst, respuestas HTTP, límite de valores, errores con ubicación y doble para tests. Funciona con ext-typst instalada o descargada con `typst:install`.
