<?php

declare(strict_types=1);

namespace Niucode\Typst;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Un PDF ya generado. Devuelto desde un controlador, se abre en el navegador.
 */
final readonly class Pdf implements Responsable
{
    public function __construct(
        public string $contents,
        public int $pages,
    ) {}

    public function inline(string $name = 'documento.pdf'): Response
    {
        return $this->response(HeaderUtils::DISPOSITION_INLINE, $name);
    }

    public function download(string $name): Response
    {
        return $this->response(HeaderUtils::DISPOSITION_ATTACHMENT, $name);
    }

    public function toResponse($request): Response
    {
        return $this->inline();
    }

    private function response(string $disposition, string $name): Response
    {
        $name = str_replace(['/', '\\'], '-', $name);

        return new Response($this->contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $name, str_replace('%', '', Str::ascii($name))),
        ]);
    }
}
