<?php

namespace Features\Conserjes\Domain\Exceptions;

use RuntimeException;

final class ConserjeDuplicadoException extends RuntimeException
{
    public static function porqueEmailYaExiste(): self
    {
        return new self('Ya existe una cuenta con ese correo electrónico.');
    }
}
