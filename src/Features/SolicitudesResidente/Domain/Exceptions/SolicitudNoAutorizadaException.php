<?php

namespace Features\SolicitudesResidente\Domain\Exceptions;

use RuntimeException;

final class SolicitudNoAutorizadaException extends RuntimeException
{
    public static function porqueNoEsPropietario(): self
    {
        return new self('Solo un propietario con una unidad vigente puede solicitar otra unidad.');
    }
}
