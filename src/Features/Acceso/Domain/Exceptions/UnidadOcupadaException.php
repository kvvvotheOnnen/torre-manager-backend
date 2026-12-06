<?php

namespace Features\Acceso\Domain\Exceptions;

use RuntimeException;

final class UnidadOcupadaException extends RuntimeException
{
    public static function porqueTieneOcupantesActivos(): self
    {
        return new self('La unidad de destino ya tiene ocupantes activos.');
    }
}
