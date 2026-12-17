<?php

declare(strict_types=1);

namespace Niucode\Typst\Engine;

/**
 * El binario publicado de ext-typst que corresponde a este PHP.
 *
 * @internal
 */
final readonly class Binary
{
    public const string VERSION = '0.6.0';

    /**
     * SHA-256 de cada zip. Van fijas porque los archivos de una versión
     * publicada en GitHub se pueden reemplazar.
     */
    private const array CHECKSUMS = [
        'php8.4-aarch64-linux-glibc-zts' => '57e34a0e062767253a26166e3dff436013fcff96479cfcf4b62e32818e438671',
        'php8.4-aarch64-linux-glibc' => '0e0ebaf35ee3688fe3a7fa2e3a99648acbfd6a823545b1d8a1137643204fb61d',
        'php8.4-aarch64-linux-musl' => '055bab055aa6ca9b9e4e738c62a1e97e2a018d6536c9791e6734efabc5aa401d',
        'php8.4-arm64-darwin-bsdlibc-zts' => 'd31d1bfc7ebf7a9fad0647ee1c36cd016d5c3eb5ba19e0b1622aa7e3ae2bf0f7',
        'php8.4-arm64-darwin-bsdlibc' => 'bf9597636f4cfdeecbe166ddee6bb3cb14eb5b875a464da7029f5d3c666d2b38',
        'php8.4-x86_64-linux-glibc-zts' => '165b8f9e19e7e9843a7abb45fc1ef14e61f6b40c6685bacdaba31da830b0b2dd',
        'php8.4-x86_64-linux-glibc' => '202c457b6c63fb2872812f345793111ea074ab6bf1542eda2d1f79a18bec387c',
        'php8.4-x86_64-linux-musl' => '3d6e6dc0898f0ec17929a689b23828f96e1b842e8b511a5a6ca9f478c728e7df',
        'php8.5-aarch64-linux-glibc-zts' => 'af411573e6dc9173375880ca222561591acac736fe14b40fa2332f0650ee6776',
        'php8.5-aarch64-linux-glibc' => 'a2323b280259de4c3b6d071de626e73a7ca4f82697eb4a72aa3d648d018dc47b',
        'php8.5-aarch64-linux-musl' => 'b1d326308e8957139526449af7a9a81a2ae5dd2a1a7a698f023592cedb36d54f',
        'php8.5-arm64-darwin-bsdlibc-zts' => 'cac707c94588ecc35df03891b00cecbf16a4e9901c97db274742d11b0bf49d9b',
        'php8.5-arm64-darwin-bsdlibc' => '87ff6d051d907780f0f19bcccb219ca82439d558ae2e377d744002747efc3389',
        'php8.5-x86_64-linux-glibc-zts' => 'f602f3b5dc9b1b7287ba2593348a407f8c52051c749b69e21cc94831a5c54a55',
        'php8.5-x86_64-linux-glibc' => '4c14a107d72a1a57b3e461fa21015a946689541953d5f6355bc5ab58c189e687',
        'php8.5-x86_64-linux-musl' => 'c4161ba37d9b836d263dea5ca46c842841ad87184d070b6378f32ad72509f8db',
        'php8.6-aarch64-linux-glibc-zts' => '27e10ec1265b8a49225fc0587a839f61c2a05571953ae5e79856a601ecd5c862',
        'php8.6-aarch64-linux-glibc' => '7b0aae538ef1b82eaace45fdb0d6455260a7a1e965c4288dee9d00100f91e56f',
        'php8.6-aarch64-linux-musl-zts' => '654021b43d3d9659ec7ba8c22cbaf2ef19a514f6a4edbe1578fdfa780f4a473c',
        'php8.6-arm64-darwin-bsdlibc-zts' => 'd8ca0801ff74a7571ae28bfbe382973d74164945afcf7f8f47d6d4ef2b662563',
        'php8.6-arm64-darwin-bsdlibc' => 'b4a5e156f820a7487f211beeda66996f4ea42e235bee3e40e1c65e0ec431fc5e',
        'php8.6-x86_64-linux-glibc-zts' => 'ec8a271c49ca4744f29c3d5799021128e35d3c26a95d86340b2d1918c52e6f95',
        'php8.6-x86_64-linux-glibc' => 'b911126d4784f9275880c5cf1edff2709109bf45cc6ae83b5d74dfd41f578ab0',
        'php8.6-x86_64-linux-musl-zts' => '38265cbef999a0405ef5c61aaaddbb272f90be667ca7ee56589092c01890d988',
    ];

    public string $path;

    public function __construct(
        string $directory,
        public string $platform,
    ) {
        $this->path = "{$directory}/ext-typst-".self::VERSION."-{$platform}.so";
    }

    public static function current(): self
    {
        $system = PHP_OS_FAMILY === 'Darwin' ? 'darwin-bsdlibc' : strtolower(PHP_OS_FAMILY).'-'.(self::isMusl() ? 'musl' : 'glibc');

        // Dentro del paquete, para que Composer lo borre junto con él.
        return new self(dirname(__DIR__, 2).'/ext', sprintf(
            'php%d.%d-%s-%s%s',
            PHP_MAJOR_VERSION,
            PHP_MINOR_VERSION,
            php_uname('m'),
            $system,
            PHP_ZTS ? '-zts' : '',
        ));
    }

    public function checksum(): ?string
    {
        return self::CHECKSUMS[$this->platform] ?? null;
    }

    public function url(): string
    {
        return 'https://github.com/carthage-software/ext-typst/releases/download/'.self::VERSION."/{$this->release()}.zip";
    }

    /** Ruta de la extensión dentro del zip. */
    public function entry(): string
    {
        return "{$this->release()}/typst.so";
    }

    private function release(): string
    {
        return 'php_typst-'.self::VERSION."_{$this->platform}";
    }

    private static function isMusl(): bool
    {
        return glob('/lib/ld-musl-*') !== [] && glob('/lib*/ld-linux-*') === [];
    }
}
