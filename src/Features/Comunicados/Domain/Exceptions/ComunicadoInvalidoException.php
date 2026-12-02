<?php

namespace Features\Comunicados\Domain\Exceptions;

use RuntimeException;

final class ComunicadoInvalidoException extends RuntimeException
{
    public static function porque(string $motivo): self
    {
        return new self($motivo);
    }
}
