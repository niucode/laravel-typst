<?php

declare(strict_types=1);

namespace Niucode\Typst\Engine;

use Niucode\Typst\Exceptions\TypstException;

/**
 * @internal
 */
interface Engine
{
    /**
     * @return array{pdf: string, pages: int}
     *
     * @throws TypstException
     */
    public function render(Job $job): array;
}
