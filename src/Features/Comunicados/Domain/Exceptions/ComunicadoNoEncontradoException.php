<?php

namespace Features\Comunicados\Domain\Exceptions;

use RuntimeException;

final class ComunicadoNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('El comunicado no existe.');
    }
}
