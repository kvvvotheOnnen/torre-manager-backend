<?php

namespace Features\Conserjes\Domain\Exceptions;

use RuntimeException;

final class ConserjeInvalidoException extends RuntimeException
{
    public static function porqueEmailNoEsConserje(): self
    {
        return new self('El correo indicado no pertenece a un conserje.');
    }

    public static function porqueUsuarioTieneOcupacion(): self
    {
        return new self('El usuario tiene ocupación de residente o propietario y no puede ser conserje.');
    }

    public static function porqueUsuarioEsAdministrador(): self
    {
        return new self('El usuario es administrador y no puede ser conserje.');
    }

    public static function porqueMembresiaTieneOtroRol(): self
    {
        return new self('El usuario ya tiene otro rol en este proyecto.');
    }

    public static function porqueRutDuplicado(): self
    {
        return new self('El RUT ya está registrado en la plataforma.');
    }
}
