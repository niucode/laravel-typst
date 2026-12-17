<?php

declare(strict_types=1);

namespace Niucode\Typst\Composer;

use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Plugin\PluginInterface;
use Composer\Script\Event;
use Composer\Script\ScriptEvents;
use Composer\Util\ProcessExecutor;

/**
 * Ejecuta `typst:install` al instalar o actualizar las dependencias.
 *
 * @internal
 */
final class Plugin implements EventSubscriberInterface, PluginInterface
{
    public function activate(Composer $composer, IOInterface $io): void {}

    public function deactivate(Composer $composer, IOInterface $io): void {}

    public function uninstall(Composer $composer, IOInterface $io): void {}

    public static function getSubscribedEvents(): array
    {
        // Después de los scripts del proyecto: `package:discover` registra el comando.
        return [ScriptEvents::POST_AUTOLOAD_DUMP => ['install', -100]];
    }

    public function install(Event $event): void
    {
        // Sin artisan no hay una aplicación: otro paquete, o una imagen a medio construir.
        if (! is_file('artisan')) {
            return;
        }

        $io = $event->getIO();
        $process = new ProcessExecutor($io);
        // Con la caché de Composer, un despliegue no depende de GitHub.
        $cache = $event->getComposer()->getConfig()->get('cache-files-dir').'/niucode/laravel-typst';

        // No detiene a Composer: la extensión también se puede instalar en PHP.
        if ($process->execute([PHP_BINARY, 'artisan', 'typst:install', '--no-interaction', "--cache={$cache}"], $output) !== 0) {
            $io->writeError('<warning>No se pudo preparar ext-typst. Instálala en PHP o ejecuta «php artisan typst:install».</warning>');
            $output .= $process->getErrorOutput();
        }

        $io->writeError(trim((string) $output));
    }
}
