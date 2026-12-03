<?php

namespace Features\Conserjes\Domain\Exceptions;

use RuntimeException;

final class ConserjeNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('Conserje no encontrado.');
    }
}
