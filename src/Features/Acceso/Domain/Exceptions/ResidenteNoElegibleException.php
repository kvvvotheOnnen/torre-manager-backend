<?php

namespace Features\Acceso\Domain\Exceptions;

use RuntimeException;

final class ResidenteNoElegibleException extends RuntimeException
{
    public static function porqueNoEsResidente(): self
    {
        return new self('El usuario indicado no está disponible para anexarse como residente.');
    }
}
